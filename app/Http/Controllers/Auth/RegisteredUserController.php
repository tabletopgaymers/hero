<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TurnstileVerification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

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
				'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
				'password' => ['required', 'confirmed', Rules\Password::defaults()],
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

		$user = DB::transaction(fn () => User::create([
			'name' => 'Commoner ' . mt_rand(100000, 999999),
			'email' => $request->email,
			'password' => Hash::make($request->password),
			'timezone' => 'UTC',
		]));

		$verificationMailFailed = false;

		try
		{
			event(new Registered($user));
		}
		catch (TransportExceptionInterface $exception)
		{
			report($exception);
			$verificationMailFailed = true;
		}

		Auth::login($user);

		activity()
			->causedBy(auth()->user()) // Optional: associate the activity with a user
			->performedOn($user) // Optional: associate the activity with an Eloquent model
			->log('User registered');

		if ($verificationMailFailed)
		{
			return redirect()->route('verification.notice')
				->with('warning', 'Your account was created, but we could not send the verification email. Select Resend Verification Email to try again.');
		}

		return redirect(route('quests.index', absolute: FALSE));
	}

	/**
	 * Display the registration view.
	 */
	public function create(TurnstileVerification $turnstile): View
	{
		return view('auth.register', ['turnstileReady' => $turnstile->isReady()]);
	}
}
