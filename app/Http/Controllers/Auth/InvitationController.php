<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
	public function accept(Request $request, #[\SensitiveParameter] string $token): RedirectResponse
	{
		$password = $request->validate([
			'password' => ['required', 'string', 'confirmed', Password::defaults()],
		])['password'];

		if (Hash::getDefaultDriver() === 'bcrypt' && strlen($password) > 72)
		{
			throw ValidationException::withMessages(['password' => 'Use a password of at most 72 bytes.']);
		}

		$user = Invitation::forToken($token)?->accept($request->user()?->id, $password);
		if (!$user)
		{
			return to_route('sign-in')->with('warning', 'This invitation is unavailable. Check your sign-in or request a new invitation.');
		}

		$request->session()->invalidate();
		$request->session()->regenerateToken();
		Auth::login($user);
		event(new Verified($user));

		return to_route('quests.index');
	}
}
