<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\OnboardingLink;
use App\Models\Quest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RibbonRegistration
{
	public static function signupOrigin(Request $request): ?string
	{
		[$hero, $signup] = match (app()->environment()) {
			'local' => ['https://tg-hero.test', 'https://tg-signup.test'],
			'production' => ['https://hero.tabletopgaymers.org', 'https://signup.tabletopgaymers.org'],
			default => [null, null],
		};

		return $hero !== null && config('app.url') === $hero && config('services.signup.origin') === $signup
			&& $request->getSchemeAndHttpHost() === $hero ? $signup : null;
	}

	private static function caller(): string
	{
		// The single Signup caller survives bearer rotation, but never an environment change.
		return hash('sha256', Invitation::environmentKey() . '|' . config('services.signup.origin'));
	}

	// Keep UUID tombstones and token digests beyond the response replay window.
	public static function clearExpiredResults(): void
	{
		DB::table('ribbon_requests')->where('caller', self::caller())
			->whereNotNull('result')->where('replay_until', '<=', now('UTC')->format('Y-m-d H:i:s.u'))
			->update(['result' => null]);
	}

	public static function usable(string $id): bool
	{
		$row = DB::table('ribbon_requests')->where(['caller' => self::caller(), 'request_id' => $id])->first();
		$link = match ($row?->link_type) {
			'invitations' => Invitation::where('token_hash', $row->token_hash)->first(),
			'onboarding' => OnboardingLink::where('token_hash', $row->token_hash)->first(),
			default => null,
		};

		return $link?->isUsable() ?? false;
	}

	public static function submit(string $id, array $data): array
	{
		$data += ['dry_run' => false];
		ksort($data);
		$fingerprint = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
		$identity = ['caller' => self::caller(), 'request_id' => $id];

		return DB::transaction(function () use ($identity, $fingerprint, $data) {
			$requests = DB::table('ribbon_requests');
			if (!$data['dry_run'])
			{
				// Reserve the UUID before touching any mutable business state.
				$requests->upsert($identity + ['fingerprint' => $fingerprint], ['caller', 'request_id'],
					['fingerprint' => DB::raw('fingerprint')]);
			}
			$row = $requests->where($identity)->lockForUpdate()->first();
			if ($row && $row->fingerprint !== $fingerprint)
			{
				throw new \DomainException('request_id_conflict');
			}
			if ($row?->replay_until)
			{
				if (!$row->result || now('UTC')->gte(CarbonImmutable::parse($row->replay_until, 'UTC')))
				{
					throw new \DomainException('reconciliation_required');
				}
				return json_decode(Crypt::decryptString($row->result), true, flags: JSON_THROW_ON_ERROR);
			}

			$email = Str::lower(trim($data['email_address']));
			$xp = RibbonAwards::record($email, $data['event_id'], $data['event_name'],
				CarbonImmutable::parse($data['accepted_at']), $data['dry_run']);
			$user = User::where('email', $email)->lockForUpdate()->first();
			$tutorial = Quest::availableRegistration()->sharedLock()->firstOrFail();
			$complete = $user && $tutorial->registrationLogFor($user)?->status === 'Completed';
			$hero = !$user ? 'invitation_ready' : ($complete ? 'registration_complete' : 'registration_required');
			if ($user && !$complete && !OnboardingLink::purposeFor($user))
			{
				throw new \DomainException('reconciliation_required');
			}

			// A stale invitation binding also makes a preview unsafe.
			if (!$user || (!$complete && $user->ever_verified === false))
			{
				$current = Invitation::inEnvironment()->where('email', $email)->where('is_current', true)
					->lockForUpdate()->first();
				if ($current && ($current->email !== $email || $current->user_id !== $user?->id))
				{
					throw new \DomainException('reconciliation_required');
				}
			}

			if ($data['dry_run'])
			{
				return [
					'dry_run' => true, 'planned_hero_status' => $hero, 'planned_xp_status' => $xp,
					'next_step_url' => null, 'next_step_expires_at' => null,
				];
			}

			$link = null;
			$type = null;
			if (!$user)
			{
				$type = 'invitations';
				$link = Invitation::issue($email, 'signup')?->refresh() ?? throw new \DomainException('reconciliation_required');
				if (!$link->signup_details)
				{
					$link->signup_details = ['first_name' => $data['first_name'], 'last_name' => $data['last_name']];
					$link->saveOrFail();
				}
			}
			elseif (!$complete)
			{
				$type = 'onboarding';
				$link = OnboardingLink::issue($user) ?? throw new \DomainException('reconciliation_required');
			}

			$result = [
				'hero_status' => $hero,
				'next_step_url' => $link ? config('app.url') . '/' . $type . '/' . $link->token : null,
				'next_step_expires_at' => $link ? CarbonImmutable::parse($link->expires_at, 'UTC')->toISOString() : null,
				'xp_status' => $xp,
			];

			$requests->update([
				'result' => Crypt::encryptString(json_encode($result, JSON_THROW_ON_ERROR)),
				'replay_until' => now('UTC')->addDays(7)->format('Y-m-d H:i:s.u'),
				'link_type' => $type, 'token_hash' => $link?->token_hash,
			]);

			return $result;
		}, 3);
	}
}
