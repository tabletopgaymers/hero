<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Quest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HeroRegistrationQuestSeeder extends Seeder
{
	public function run(): void
	{
		DB::transaction(function(): void
		{
			if (Quest::heroRegistration()->exists())
			{
				return;
			}

			$candidates = Quest::query()
				->whereIn('title', ['Hero Registration', 'Complete Your Hero Registration'])
				->limit(2)
				->get();

			if ($candidates->isNotEmpty())
			{
				$quest = $candidates->first();
				if ($candidates->count() !== 1 || $quest->system_key !== null
					|| (int) $quest->min_level !== 0 || (int) $quest->xp !== Quest::HERO_REGISTRATION_XP
					|| $quest->status !== 'Active' || $quest->feedback_type !== 'Hide' || (int) $quest->repeatable !== 0)
				{
					throw new RuntimeException('Hero Registration quest could not be identified unambiguously. Review the legacy quest before rerunning provisioning.');
				}

				// Preserve the legacy row and its logs, including the original timestamps.
				$quest->timestamps = false;
				$quest->system_key = Quest::HERO_REGISTRATION_KEY;
				$quest->save();

				return;
			}

			$category = Category::query()->firstOrCreate(
				['name' => 'Community Events'],
				['description' => 'Special events with unique rewards'],
			);

			$quest = new Quest([
				'category_id' => $category->id,
				'title' => 'Hero Registration',
				'intro_text' => <<<'HTML'
<h2>Welcome Hero! ⚔</h2>
<p>We are truly grateful for your interest in helping Tabletop Gaymers grow. Everyone involved with TG is a volunteer. We want to provide you with this opportunity to get involved without having to make any financial or recurring time commitments. Together we'll make a difference!</p>
HTML,
				'accept_text' => <<<'HTML'
<h2>To Get Started</h2>
<p>Your first quest is to complete your registration. Click "<strong>Accept Quest</strong>" to get started!</p>
HTML,
				'directions_text' => strtr(<<<'HTML'
<h2>Quest Accepted! 🎉</h2>
<p>When you accept a quest, it will be added to your <strong><a href="../../quest-log">Quest Log</a></strong> in case you need to find it later. From there, you can see any quests you've accepted and past ones that you've completed.</p>
<p>Sometimes, after you accept a quest, the description will change, and you will be able to see additional information about the quest and details on how to complete the quest. Some quests you will be able to complete "on your honor", meaning nobody's going to check your work; others will be automatically completed when your quest has been verified; and some are a combination where you'll get an instant XP reward when you complete the quest and bonus XP later when someone verifies your contribution.</p>
<h3>Completing This Quest</h3>
<p>This is an automatic quest. Once you submit your <a href="../../hero-registration">Hero Registration Form</a> this quest will automatically be marked as complete.</p>
<ul>
<li style="font-weight: bold;"><a href="../../hero-registration"><strong>Complete Hero Registration Form</strong></a></li>
</ul>
<h3>Dropping This Quest</h3>
<p>In rare cases, like this one, you will not be able to drop a quest after it's been accepted. But for most quests, there will be a "Drop Quest" button beneath the Quest Details box. It's no big deal if you change your mind and decide that you don't want to complete a quest that you've accepted. Dropping the quest will let us know that we might need to look elsewhere for help.</p>
<h3>Need Help?</h3>
<p>Eventually we hope to have a few help pages, but for the time being you can email us at <a href="mailto:hero@TabletopGaymers.org">hero@TabletopGaymers.org</a>.</p>
HTML, [
					'../../quest-log' => route('quest-log.index', absolute: false),
					'../../hero-registration' => route('profile.hero-registration', absolute: false),
				]),
				'complete_text' => str_replace('../../profile', route('profile.show-profile-own', absolute: false), <<<'HTML'
<h2>Quest Completed!</h2>
<p>You have completed your registration and the information has been added to <a href="../../profile">your profile</a>.</p>
<p>If you ever need to make changes, you can get to your profile by clicking on your <strong>Hero Name</strong> in the upper right and then selecting <a href="../../profile"><strong>Profile</strong></a>.</p>
HTML),
				'bonus_xp_text' => <<<'HTML'
May be awarded based on your past experience volunteering for Tabletop Gaymers.
HTML,
				'feedback_text' => <<<'HTML'
<h2>Give Feedback</h2>
<p>Does this appear?</p>
HTML,
				'feedback_type' => 'Hide',
				'min_level' => 0,
				'xp' => Quest::HERO_REGISTRATION_XP,
				'status' => 'Active',
				'repeatable' => 0,
			]);
			$quest->system_key = Quest::HERO_REGISTRATION_KEY;
			$quest->save();
		});
	}
}
