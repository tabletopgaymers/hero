<?php

namespace App\Http\Middleware;

use App\Models\Quest;
use Closure;
use Illuminate\Http\Request;

class RequireHeroRegistration
{
	public function handle(Request $request, Closure $next, string $context = 'play'): mixed
	{
		// Reports and attachments also support staff review. Player actions never bypass setup.
		if ($context === 'review' && $request->user()->hasAnyRole(['manager', 'admin']))
		{
			return $next($request);
		}

		$registration = Quest::availableRegistration()->first();
		$questId = $request->route('quest')?->id ?? $request->route('questLog')?->quest_id
			?? $request->route('questId');

		if ($registration && ((int) $questId === $registration->id
			|| $registration->registrationLogFor($request->user())?->status === 'Completed'))
		{
			return $next($request);
		}

		return to_route('quests.index')->with('warning', $registration
			? 'Complete Hero Registration before playing other quests.'
			: 'Hero Registration is unavailable.');
	}
}
