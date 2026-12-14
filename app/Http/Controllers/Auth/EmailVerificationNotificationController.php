<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\HeroInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationNotificationController extends Controller
{
	public function store(Request $request): RedirectResponse
	{
		$user = $request->user();
		if ($user->ever_verified === null)
		{
			return to_route('verification.notice');
		}
		if ($user->hasVerifiedEmail())
		{
			return to_route('quests.index');
		}

		if ($user->ever_verified === false)
		{
			HeroInvitation::deliver(Invitation::issue($user->email, 'hero'));
		}
		else
		{
			$recipient = DB::transaction(function () use ($user) {
				$recipient = User::lockForUpdate()->findOrFail($user->id);
				abort_unless($recipient->ever_verified && !$recipient->hasVerifiedEmail()
					&& $user->email === $recipient->email, 403);
				$recipient->email_change_id = (string) Str::uuid();
				$recipient->saveOrFail();
				return $recipient;
			});

			try
			{
				$recipient->sendEmailVerificationNotification();
			}
			catch (TransportExceptionInterface)
			{
				return back()->with('warning', 'We could not send the confirmation. Please resend it.');
			}
		}

		return to_route('verification.notice')->with('status', 'verification-link-sent');
	}
}
