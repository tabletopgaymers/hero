<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\OnboardingLink;
use App\Models\User;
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
	public function preview(Request $request, #[\SensitiveParameter] string $token): Response
	{
		$link = OnboardingLink::forToken($token);
		$available = $link?->isUsable();
		$conflict = $request->user() && $request->user()->id !== $link?->user_id;
		$view = match ($available ? $link->purpose : null) {
			'setup' => 'auth.invitation',
			'confirm' => 'auth.confirm-email',
			default => 'auth.onboarding',
		};

		return response()->view($view, [
			'conflict' => $conflict, 'available' => $available, 'replaceable' => false,
			'owner' => $request->user() && !$conflict,
		])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
	}

	public function resume(Request $request, #[\SensitiveParameter] string $token): RedirectResponse
	{
		$link = OnboardingLink::forToken($token);
		$signedInId = $request->user()?->id;
		$user = null;
		if ($link?->isUsable() && ($signedInId === null || $signedInId === $link->user_id))
		{
			$password = $link->purpose === 'setup' ? $this->password($request) : null;
			$user = $link->redeem($signedInId, $password);
		}
		if (!$user)
		{
			return to_route('quests.index')->with('warning', 'This link cannot be used. Sign in to the correct account to continue.');
		}

		return $this->signIn($request, $user, $link->purpose !== 'sign-in');
	}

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

	private function password(Request $request): string
	{
		$password = $request->validate([
			'password' => ['required', 'string', 'confirmed', Password::defaults()],
		])['password'];

		if (Hash::getDefaultDriver() === 'bcrypt' && strlen($password) > 72)
		{
			throw ValidationException::withMessages(['password' => 'Use a password of at most 72 bytes.']);
		}

		return $password;
	}

	public function accept(Request $request, #[\SensitiveParameter] string $token): RedirectResponse
	{
		$password = $this->password($request);
		$user = Invitation::forToken($token)?->accept($request->user()?->id, $password);
		if (!$user)
		{
			return to_route('sign-in')->with('warning', 'This invitation is unavailable. Check your sign-in or request a new invitation.');
		}

		return $this->signIn($request, $user, true);
	}

	private function signIn(Request $request, User $user, bool $verifiedNow): RedirectResponse
	{
		$request->session()->invalidate();
		$request->session()->regenerateToken();
		Auth::login($user);
		if ($verifiedNow)
		{
			event(new Verified($user));
		}

		return to_route('quests.index');
	}
}
