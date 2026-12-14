<?php

namespace App\Models;

use App\Services\RibbonAwards;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class Invitation extends Model
{
	public $timestamps = false;

	protected $hidden = ['token', 'token_hash', 'email', 'signup_details'];
	protected $fillable = [
		'environment_key', 'email', 'user_id', 'origin', 'token', 'token_hash',
		'issued_at', 'expires_at', 'is_current',
	];

	protected function casts(): array
	{
		return ['signup_details' => 'encrypted:array', 'token' => 'encrypted', 'user_id' => 'integer', 'is_current' => 'boolean'];
	}

	public static function environmentKey(): string
	{
		return hash('sha256', app()->environment() . '|' . config('app.url'));
	}

	public function scopeInEnvironment(Builder $query): Builder
	{
		return $query->where('environment_key', self::environmentKey());
	}

	public static function forToken(#[\SensitiveParameter] string $token): ?self
	{
		return static::inEnvironment()->where('token_hash', hash('sha256', $token))->first();
	}

	private static function eligible(string $email, ?User $user): bool
	{
		return !$user || ($user->ever_verified === false && !$user->hasVerifiedEmail()
			&& Str::lower($user->email) === $email);
	}

	public function accept(?int $signedInId, #[\SensitiveParameter] string $password): ?User
	{
		return DB::transaction(function () use ($signedInId, $password) {
			// Lock in issuance order. Neither the preview nor an earlier lookup is authoritative.
			$user = User::where('email', $this->email)->lockForUpdate()->first();
			$current = static::whereKey($this->id)->where('environment_key', self::environmentKey())
				->where('token_hash', $this->token_hash)->where('is_current', true)->lockForUpdate()->first();

			if (!$current || $current->email !== $this->email || $current->user_id !== $user?->id
				|| ($signedInId !== null && $signedInId !== $current->user_id)
				|| !self::eligible($current->email, $user)
				|| now('UTC')->gte(CarbonImmutable::parse($current->expires_at, 'UTC')))
			{
				return null;
			}

			if ($user && Hash::check($password, $user->password))
			{
				throw ValidationException::withMessages(['password' => 'Choose a different password.']);
			}

			$user ??= new User([
				'email' => $current->email,
				'first_name' => $current->signup_details['first_name'] ?? null,
				'last_name' => $current->signup_details['last_name'] ?? null,
				'name' => 'Commoner ' . random_int(100000, 999999),
				'timezone' => 'UTC',
			]);
			$user->password = Hash::make($password);
			$user->setRememberToken(Str::random(60));
			$user->setup_invitation_id = $current->id;
			$user->email_verified_at = now();
			$user->saveOrFail();
			RibbonAwards::claim($user);
			Password::broker()->deleteToken($user);

			$current->user_id = $user->id;
			$current->accepted_at = now('UTC');
			$current->is_current = null;
			$current->saveOrFail();

			return $user;
		}, 3);
	}

	// A preview is advisory. Redemption must recheck the invitation and user under lock.
	private function stillCurrent(): bool
	{
		if (!$this->is_current || $this->environment_key !== self::environmentKey())
		{
			return false;
		}

		$user = User::where('email', $this->email)->first();
		return $this->user_id === $user?->id && self::eligible($this->email, $user)
			&& static::whereKey($this->id)->where('is_current', true)->exists();
	}

	public function isUsable(): bool
	{
		return $this->stillCurrent() && now('UTC')->lt(CarbonImmutable::parse($this->expires_at, 'UTC'));
	}

	public function canReplace(): bool
	{
		$now = now('UTC');

		return $this->stillCurrent()
			&& $now->gte(CarbonImmutable::parse($this->expires_at, 'UTC'))
			&& $now->lt(CarbonImmutable::parse($this->issued_at, 'UTC')->addDays(105));
	}

	// A fresh registration can issue a new invitation. Recovery must name the expired one.
	public static function issue(string $email, string $origin, ?self $expired = null): ?self
	{
		$email = Str::lower(trim($email));
		if (!in_array($origin, ['hero', 'signup'], true)
			|| validator(['email' => $email], ['email' => 'required|email|max:255'])->fails())
		{
			throw new InvalidArgumentException('Invalid invitation details.');
		}

		return DB::transaction(function () use ($email, $origin, $expired) {
			$user = User::where('email', $email)->lockForUpdate()->first();
			if (!self::eligible($email, $user))
			{
				return null;
			}

			$current = ['environment_key' => self::environmentKey(), 'email' => $email, 'is_current' => true];
			$query = static::query()->lockForUpdate();
			$previous = (clone $query)->where($current)->first();
			if ($expired && (!$expired->is($previous) || !$previous->canReplace()))
			{
				return null;
			}

			if ($previous)
			{
				if ($previous->email !== $email || $previous->user_id !== $user?->id)
				{
					return null;
				}
				if (now('UTC')->lt(CarbonImmutable::parse($previous->expires_at, 'UTC')))
				{
					return $previous;
				}

				$previous->is_current = null;
				$previous->superseded_at = now('UTC');
				$previous->save();
			}

			$issued = CarbonImmutable::now('UTC');
			$token = (string) Str::uuid();
			$invitation = $query->createOrFirst($current, [
				'user_id' => $user?->id,
				'origin' => $expired ? $previous->origin : $origin,
				'token' => $token,
				'token_hash' => hash('sha256', $token),
				'issued_at' => $issued,
				'expires_at' => $issued->addDays(15),
			]);

			if ($expired && $previous->signup_details && !$invitation->signup_details)
			{
				$invitation->signup_details = $previous->signup_details;
				$invitation->saveOrFail();
			}

			return $invitation->email === $email && $invitation->user_id === $user?->id ? $invitation : null;
		}, 3);
	}

	public static function supersedeFor(string $email): void
	{
		static::where('environment_key', self::environmentKey())->where('email', $email)
			->where('is_current', true)->update(['is_current' => null, 'superseded_at' => now('UTC')]);
	}

	public function revoke(): bool
	{
		return static::whereKey($this->getKey())->where('environment_key', self::environmentKey())
			->where('is_current', true)->update(['is_current' => null, 'revoked_at' => now('UTC')]) === 1;
	}
}
