<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Quest;
use App\Models\QuestLog;
use App\Models\RibbonAward;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RibbonAwards
{
	private static function ensureRecipient(string $email): void
	{
		DB::table('ribbon_recipients')->upsert([
			'email' => $email, 'environment_key' => Invitation::environmentKey(),
		], ['email'], ['id' => DB::raw('id')]);
	}

	// Under the user lock, remember ownership even if the first delivery is still in transit.
	public static function rememberOwner(User $hero): void
	{
		if (!$hero->hasVerifiedEmail())
		{
			return;
		}

		$email = Str::lower(trim($hero->email));
		self::ensureRecipient($email);
		DB::table('ribbon_recipients')->where('email', $email)
			->where('environment_key', Invitation::environmentKey())->whereNull('user_id')
			->update(['user_id' => $hero->id]);
	}

	// Caller supplies validated Signup fields. Let reconciliation abort the whole delivery.
	public static function record(string $email, int $eventId, string $name, CarbonInterface $acceptedAt, bool $dryRun = false): string
	{
		$email = Str::lower(trim($email));

		return DB::transaction(function () use ($email, $eventId, $name, $acceptedAt, $dryRun) {
			$user = User::where('email', $email)->lockForUpdate()->first();
			if (!$dryRun)
			{
				self::ensureRecipient($email);
			}
			$recipient = DB::table('ribbon_recipients')->where('email', $email)->lockForUpdate()->first();
			$user ??= User::where('email', $email)->lockForUpdate()->first();

			if (($recipient && ($recipient->environment_key !== Invitation::environmentKey() || $recipient->email !== $email))
				|| ($user && (Str::lower($user->email) !== $email || $user->ever_verified === null))
				|| ($recipient?->user_id && $recipient->user_id !== $user?->id))
			{
				throw new \DomainException('reconciliation_required');
			}

			$instant = $acceptedAt->copy()->utc()->format('Y-m-d H:i:s.u');
			$prior = RibbonAward::where('recipient_id', $recipient?->id)->where('event_id', $eventId)->lockForUpdate()->first();
			if ($prior && ($prior->needs_review || $instant < $prior->accepted_at))
			{
				throw new \DomainException('reconciliation_required');
			}

			$quest = Quest::where('system_key', Quest::RIBBON_KEY)->sharedLock()->firstOrFail();
			if (!$prior)
			{
				if ($user && RibbonAward::where('user_id', $user->id)->where('event_id', $eventId)->lockForUpdate()->exists())
				{
					throw new \DomainException('reconciliation_required');
				}

				$xp = RibbonQuest::rewardAt($quest, $acceptedAt) ?? throw new \DomainException('reconciliation_required');
				if ($dryRun)
				{
					return 'recorded';
				}
				RibbonAward::insert([
					'recipient_id' => $recipient->id, 'event_id' => $eventId, 'event_name' => $name,
					'accepted_at' => $instant, 'xp' => $xp,
				]);
			}

			if (!$dryRun && $user?->hasVerifiedEmail())
			{
				self::claim($user);
			}

			return $prior ? 'already_recorded' : 'recorded';
		}, 3);
	}

	// Called inside the same transaction that locked or created this user.
	public static function claim(User $hero, bool $tutorialJustCompleted = false): void
	{
		if (!$hero->hasVerifiedEmail())
		{
			return;
		}

		$email = Str::lower($hero->email);
		$recipient = DB::table('ribbon_recipients')->where('email', $email)->lockForUpdate()->first();
		if ($recipient && $recipient->environment_key === Invitation::environmentKey()
			&& $recipient->email === $email && (!$recipient->user_id || $recipient->user_id === $hero->id))
		{
			DB::table('ribbon_recipients')->where('id', $recipient->id)->update(['user_id' => $hero->id]);
			$unbound = RibbonAward::where('recipient_id', $recipient->id)->whereNull('user_id')
				->where('needs_review', false)->lockForUpdate()->get();
			foreach ($unbound as $award)
			{
				// Two addresses may have earned the same event before verification.
				if (RibbonAward::where('user_id', $hero->id)->where('event_id', $award->event_id)->lockForUpdate()->exists())
				{
					$award->needs_review = true;
				}
				else
				{
					$award->user_id = $hero->id;
				}
				$award->saveOrFail();
			}
		}

		$pending = RibbonAward::pending()->where('ribbon_awards.user_id', $hero->id)->lockForUpdate()->get();
		if ($pending->isNotEmpty() && $hero->questLogs()
			->where('quest_id', Quest::heroRegistration()->sharedLock()->firstOrFail()->id)
			->where('status', 'Completed')->lockForUpdate()->exists())
		{
			$quest = Quest::where('system_key', Quest::RIBBON_KEY)->firstOrFail();
			foreach ($pending as $award)
			{
				self::post($hero, $quest, $award);
			}
			$hero->levelUp(true);
		}
		elseif ($tutorialJustCompleted)
		{
			$hero->levelUp();
		}
	}

	private static function post(User $hero, Quest $quest, RibbonAward $award): void
	{
		$log = $award->event_id === 0 ? $hero->questLogs()->where('quest_id', $quest->id)
			->where('status', 'Accepted')->lockForUpdate()->first() : null;
		$log ??= new QuestLog(['user_id' => $hero->id, 'quest_id' => $quest->id, 'accepted_at' => now()]);
		$log->fill(['status' => 'Completed', 'completed_at' => now(), 'xp_awarded' => $award->xp, 'xp_bonus' => 0]);
		// Award badges once for the whole batch, including any levels crossed.
		if (!$log->saveQuietly())
		{
			throw new \RuntimeException('Ribbon completion failed.');
		}
		$award->quest_log_id = $log->id;
		$award->saveOrFail();
	}
}
