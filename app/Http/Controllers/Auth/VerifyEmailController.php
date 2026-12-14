<?php

namespace App\Http\Controllers\Auth;

use App\Services\RibbonAwards;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class VerifyEmailController extends Controller
{
	public function legacy(Request $request): RedirectResponse
	{
		return to_route($request->user() ? 'verification.notice' : 'register')
			->with('warning', 'This link has been retired. Request a new invitation or sign in to verify a changed address.');
	}

	public function confirm(Request $request, string $id, string $hash): Response|RedirectResponse
	{
		if (!$request->isMethod('post'))
		{
			return response()->view('auth.confirm-email', ['owner' => (string) $request->user()?->id === $id])
				->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
		}

		abort_unless($request->user() && (string) $request->user()->id === $id, 403);

		$user = DB::transaction(function () use ($id, $hash) {
			$user = User::lockForUpdate()->findOrFail($id);
			abort_unless($user->ever_verified && !$user->hasVerifiedEmail() && $user->email_change_id
				&& hash_equals($user->emailChangeHash(), $hash), 403);

			Password::broker()->deleteToken($user);
			$user->email_change_id = null;
			$user->email_verified_at = now();
			$user->saveOrFail();
			RibbonAwards::claim($user);
			return $user;
		});

		event(new Verified($user));

		return to_route('quests.index')->with('success', 'Your email address has been verified.');
	}
}
