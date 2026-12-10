<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UnauthenticatedVerifyEmail
{
	/**
	 * Handle an incoming request.
	 *
	 * @param Request $request
	 * @param Closure $next
	 * @return mixed
	 */
	public function handle(Request $request, Closure $next): mixed
	{
		$guard = Auth::guard();

		if ($guard->check() || !$request->route('id') || !$request->route('hash'))
		{
			return $next($request);
		}

		abort_unless($guard->onceUsingId($request->route('id')), 404);

		try
		{
			return $next($request);
		}
		finally
		{
			$guard->forgetUser();
		}
	}
}