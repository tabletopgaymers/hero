<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Response;

class NewPasswordController extends Controller
{
	/**
	 * Display the password reset view.
	 */
	public function create(Request $request): Response
	{
		return response()->view('auth.reset-password', ['request' => $request])
			->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
	}

	/**
	 * Handle an incoming new password request.
	 *
	 * @throws \Illuminate\Validation\ValidationException
	 */
	public function store(Request $request): RedirectResponse
	{
		$request->validate([
			'token' => ['required', 'string'],
			'email' => ['required', 'email'],
			'password' => ['required', 'confirmed', Rules\Password::defaults()],
		]);

		// Check the token and write under the same user lock as first setup.
		$status = DB::transaction(fn () => Password::reset(
			$request->only('email', 'password', 'password_confirmation', 'token') + [
				'verified' => fn ($query) => $query->whereNotNull('email_verified_at')->lockForUpdate(),
			],
			function($user) use ($request)
			{
				$user->forceFill([
					'password' => Hash::make($request->password),
					'remember_token' => Str::random(60),
				])->save();

				event(new PasswordReset($user));
			}
		));

		// If the password was successfully reset, we will redirect the user back to
		// the application's home authenticated view. If there is an error we can
		// redirect them back to where they came from with their error message.
		return $status == Password::PASSWORD_RESET
			? redirect()->route('sign-in')->with('status', __($status))
			: back()->withInput($request->only('email'))
				->withErrors(['email' => __(Password::INVALID_TOKEN)]);
	}
}
