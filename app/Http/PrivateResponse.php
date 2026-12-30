<?php

namespace App\Http;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class PrivateResponse
{
	private const ROOTS = [
		'invitations', 'onboarding', 'confirm-email', 'verify-email', 'reset-password',
		'api/v1/ribbon-registrations',
	];

	private static function matches(Request $request): bool
	{
		$path = trim($request->decodedPath(), '/');
		foreach (self::ROOTS as $root) {
			if ($path === $root || str_starts_with($path, $root . '/')) {
				return true;
			}
		}

		return false;
	}

	public static function suppressReport(): bool
	{
		// Artisan also binds a request. Only redact during an actual HTTP lifecycle.
		if (!app()->resolved(Kernel::class) || !app(Kernel::class)->requestStartedAt()
			|| !app()->bound('request') || !self::matches(request())) {
			return false;
		}

		Log::error('Private HTTP request failed.');
		return true;
	}

	public static function protect(Request $request, Response $response, bool $exception = false): Response
	{
		if (!self::matches($request)) {
			return $response;
		}

		if ($exception && $response->getStatusCode() === 500) {
			$response = $request->is('api/*') || $request->expectsJson()
				? response()->json(['message' => 'Server Error'], 500)
				: response('Server Error', 500);
		}

		$response->headers->set('Cache-Control', 'private, no-store, no-transform');
		$response->headers->set('Referrer-Policy', 'no-referrer');

		return $response;
	}
}
