<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureCurrentSetup
{
	public function handle(Request $request, Closure $next): mixed
	{
		// File sessions cannot be enumerated by user. A pre-setup login has no matching stamp.
		$setup = $request->user()?->setup_invitation_id;
		if ($setup !== null && $request->session()->get('hero.setup') !== $setup)
		{
			Auth::guard('web')->logoutCurrentDevice();
			$request->session()->invalidate();
			$request->session()->regenerateToken();

			return redirect()->route('sign-in');
		}

		return $next($request);
	}
}
