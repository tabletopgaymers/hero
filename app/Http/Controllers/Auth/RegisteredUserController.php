<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Notifications\HeroInvitation;
use App\Services\TurnstileVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
	/**
	 * Handle an incoming registration request.
	 *
	 * @throws \Illuminate\Validation\ValidationException
	 */
	public function store(Request $request, TurnstileVerification $turnstile): RedirectResponse
	{
		try
		{
			$turnstile->assertReady();
			$validated = $request->validate([
				'email' => ['required', 'string', 'email', 'max:255'],
				TurnstileVerification::FIELD => ['required', 'string', 'max:2048'],
			], [
				TurnstileVerification::FIELD . '.required' => 'Complete the security check and try again.',
				TurnstileVerification::FIELD . '.*' => 'Start a fresh security check and try again.',
			]);
			$turnstile->verify($validated[TurnstileVerification::FIELD]);
		}
		catch (ValidationException $exception)
		{
			if ($request->expectsJson())
			{
				throw $exception;
			}

			$email = $request->input('email');
			$oldInput = is_string($email) && strlen($email) <= 255 ? ['email' => $email] : [];

			return to_route('register')->withErrors($exception->errors())->withInput($oldInput);
		}

		HeroInvitation::deliver(Invitation::issue($validated['email'], 'hero'));

		return to_route('register')->with('status', 'Check your inbox. If this address is eligible, we’ll send a setup link. Already registered? Sign in or request a password reset.');
	}

	/**
	 * Display the registration view.
	 */
	public function create(TurnstileVerification $turnstile): View
	{
		return view('auth.register', ['turnstileReady' => $turnstile->isReady()]);
	}
}
