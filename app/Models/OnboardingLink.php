<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnboardingLink extends Model
{
	public $timestamps = false;
	protected $hidden = ['token', 'token_hash', 'binding'];
	protected $casts = ['token' => 'encrypted'];
	private const UTC = 'Y-m-d H:i:s.u';

	private static function purposeFor(User $user): ?string
	{
		return match (true) {
			$user->hasVerifiedEmail() => 'sign-in',
			$user->ever_verified === false => 'setup',
			$user->ever_verified && $user->email_change_id => 'confirm',
			default => null,
		};
	}

	private static function binding(User $user): string
	{
		return hash('sha256', implode('|', [
			$user->id, $user->emailChangeHash(), $user->getAuthPassword(), $user->email_verified_at,
		]));
	}

	// Only an internal, matched account may request continuation. No delivery here.
	public static function issue(User $matched): ?self
	{
		return DB::transaction(function () use ($matched) {
			$user = User::lockForUpdate()->findOrFail($matched->id);
			if ($matched->email !== $user->email || !($purpose = self::purposeFor($user)))
			{
				throw new \DomainException('reconciliation_required');
			}
			if (Quest::availableRegistration()->firstOrFail()->registrationLogFor($user)?->status === 'Completed')
			{
				return null;
			}

			$link = self::where('user_id', $user->id)->where('environment_key', Invitation::environmentKey())
				->lockForUpdate()->first() ?? new self();
			if ($link->exists && $link->matches($user))
			{
				return $link;
			}

			$invitation = $purpose === 'setup'
				? (Invitation::issue($user->email, 'signup') ?? throw new \DomainException('reconciliation_required'))
				: null;
			$now = CarbonImmutable::now('UTC');
			$token = (string) Str::uuid();
			$link->forceFill([
				'user_id' => $user->id, 'environment_key' => Invitation::environmentKey(),
				'purpose' => $purpose, 'binding' => self::binding($user), 'invitation_id' => $invitation?->id,
				'token' => $token, 'token_hash' => hash('sha256', $token),
				'issued_at' => $invitation?->issued_at ?? $now->format(self::UTC),
				'expires_at' => $invitation?->expires_at ?? $now->addDays(15)->format(self::UTC),
				'consumed_at' => null,
			])->saveOrFail();

			return $link->refresh();
		}, 3);
	}

	public static function forToken(#[\SensitiveParameter] string $token): ?self
	{
		return self::where('environment_key', Invitation::environmentKey())
			->where('token_hash', hash('sha256', $token))->first();
	}

	private function matches(User $user): bool
	{
		$now = CarbonImmutable::now('UTC');
		return !$this->consumed_at && $this->user_id === $user->id
			&& $this->environment_key === Invitation::environmentKey()
			&& $this->purpose === self::purposeFor($user) && hash_equals($this->binding, self::binding($user))
			&& $now->gte(CarbonImmutable::parse($this->issued_at, 'UTC'))
			&& $now->lt(CarbonImmutable::parse($this->expires_at, 'UTC'))
			&& ($this->purpose !== 'setup' || Invitation::find($this->invitation_id)?->isUsable());
	}

	public function isUsable(): bool
	{
		$current = self::whereKey($this->id)->where('token_hash', $this->token_hash)->first();
		$user = User::find($this->user_id);
		$quest = Quest::availableRegistration()->first();

		return $current && $user && $quest && $current->matches($user)
			&& $quest->registrationLogFor($user)?->status !== 'Completed';
	}

	public function redeem(?int $signedInId, #[\SensitiveParameter] ?string $password): ?User
	{
		return DB::transaction(function () use ($signedInId, $password) {
			$user = User::lockForUpdate()->find($this->user_id);
			$link = self::whereKey($this->id)->where('token_hash', $this->token_hash)->lockForUpdate()->first();
			$quest = Quest::availableRegistration()->first();
			if (!$user || !$link || !$quest || !$link->matches($user)
				|| ($signedInId !== null && $signedInId !== $user->id)
				|| $quest->registrationLogFor($user)?->status === 'Completed')
			{
				return null;
			}

			if ($link->purpose === 'setup')
			{
				$user = $password === null ? null : Invitation::find($link->invitation_id)?->accept($signedInId, $password);
				if (!$user)
				{
					return null;
				}
			}
			elseif ($link->purpose === 'confirm')
			{
				if ($signedInId !== $user->id)
				{
					return null;
				}
				$user->confirmEmailChange();
			}

			$link->consumed_at = now('UTC')->format(self::UTC);
			$link->saveOrFail();
			return $user;
		}, 3);
	}
}
