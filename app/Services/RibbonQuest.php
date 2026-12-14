<?php

namespace App\Services;

use App\Models\Quest;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RibbonQuest
{
	private const TITLE = 'Register Ribbon Bonus Quest';
	private const UTC_FORMAT = 'Y-m-d H:i:s.u';

	public static function setup(): Quest
	{
		return DB::transaction(function () {
			$quest = Quest::where('system_key', Quest::RIBBON_KEY)->lockForUpdate()->first();
			if (!$quest)
			{
				if (Quest::where('title', self::TITLE)->exists())
				{
					throw new \LogicException('Resolve the existing ribbon quest title before setup.');
				}

				$quest = new Quest([
					'title' => self::TITLE,
					'intro_text' => '<p>Register your ribbon with Tabletop Gaymers to earn bonus XP.</p>',
					'directions_text' => '<p>Use your verified Hero email address when you register.</p>',
					'status' => 'Draft',
					'min_level' => 1,
					'xp' => 10,
					'feedback_type' => 'Hide',
					'repeatable' => 0,
				]);
				$quest->system_key = Quest::RIBBON_KEY;
				$quest->saveOrFail();
			}

			if (!self::history($quest)->exists())
			{
				self::recordReward($quest);
			}

			return $quest;
		}, 3);
	}

	public static function update(Quest $quest, array $validated): void
	{
		DB::transaction(function () use ($quest, $validated) {
			$current = Quest::where('system_key', Quest::RIBBON_KEY)->lockForUpdate()->findOrFail($quest->id);
			$current->fill($validated);
			$changed = $current->isDirty('xp');
			$current->saveOrFail();
			if ($changed)
			{
				self::recordReward($current);
			}
		});
	}

	private static function history(Quest $quest): Builder
	{
		return DB::table('ribbon_quest_rewards')->where('quest_id', $quest->id);
	}

	private static function recordReward(Quest $quest): void
	{
		// Format explicitly. Laravel's default date binding discards fractional seconds.
		$effective = now('UTC')->format(self::UTC_FORMAT);
		if (self::history($quest)->where('effective_at', '>=', $effective)->exists())
		{
			throw ValidationException::withMessages(['xp' => 'Reward time must advance. Please retry the change.']);
		}

		DB::table('ribbon_quest_rewards')->insert([
			'quest_id' => $quest->id, 'effective_at' => $effective, 'xp' => $quest->xp,
		]);
	}

	public static function rewardAt(Quest $quest, CarbonInterface $acceptedAt): ?int
	{
		return self::history($quest)
			->where('effective_at', '<=', $acceptedAt->copy()->utc()->format(self::UTC_FORMAT))
			->sharedLock()->orderByDesc('effective_at')->value('xp');
	}
}
