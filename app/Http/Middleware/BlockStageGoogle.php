<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockStageGoogle
{
	public function handle(Request $request, Closure $next): Response
	{
		abort_if(config('app.env') === 'stage', 404);

		return $next($request);
	}
}
