<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetLinkController extends Controller
{
	/**
	 * Display the password reset link request view.
	 */
	public function create(): View
	{
		return view('auth.forgot-password');
	}

	/**
	 * Handle an incoming password reset link request.
	 *
	 * @throws \Illuminate\Validation\ValidationException
	 */
	public function store(Request $request): RedirectResponse
	{
		$request->validate([
			'email' => ['required', 'email'],
		]);

		try
		{
			Password::sendResetLink([
				'email' => $request->email,
				'verified' => fn ($query) => $query->whereNotNull('email_verified_at'),
			]);
		}
		catch (TransportExceptionInterface)
		{
			logger()->warning('Password reset mail transport failed.');
		}

		return back()->with('status', 'If the address is eligible, we will send a password reset link.');
	}
}
