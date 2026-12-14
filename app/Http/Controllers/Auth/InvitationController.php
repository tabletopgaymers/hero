<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Notifications\HeroInvitation;
use Illuminate\Http\Response;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
	public function show(Request $request, #[\SensitiveParameter] string $token): Response
	{
		$invitation = Invitation::forToken($token);
		$conflict = $request->user() && $request->user()->id !== $invitation?->user_id;

		return response()->view('auth.invitation', [
			'conflict' => $conflict,
			'available' => $invitation?->isUsable(),
			'replaceable' => $invitation?->canReplace(),
		])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
	}

	public function replace(Request $request, #[\SensitiveParameter] string $token): RedirectResponse
	{
		$old = Invitation::forToken($token);
		if ($old && (!$request->user() || $request->user()->id === $old->user_id))
		{
			HeroInvitation::deliver(Invitation::issue($old->email, $old->origin, $old));
		}

		return to_route('invitations.show', ['token' => $token])
			->with('status', 'If a replacement was available, check the original inbox for a new link.');
	}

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
