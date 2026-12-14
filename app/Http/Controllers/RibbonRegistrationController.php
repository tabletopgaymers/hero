<?php

namespace App\Http\Controllers;

use App\Services\RibbonRegistration;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RibbonRegistrationController extends Controller
{
	public function __invoke(Request $request): JsonResponse
	{
		$id = $request->header('TG-Request-Id');
		$headers = ['Cache-Control' => 'no-store'];
		if (Str::isUuid($id) && count($request->headers->all('TG-Request-Id')) === 1)
		{
			$headers['TG-Request-Id'] = $id;
		}

		try
		{
			$key = config('services.signup.api_key');
			if (config('services.signup.api_enabled') !== true || !is_string($key) || !preg_match('~\A[A-Za-z0-9._+/\x7e-]+=*\z~', $key)
				|| !app()->environment('local') || config('app.url') !== 'https://tg-hero.test'
				|| config('services.signup.origin') !== 'https://tg-signup.test'
				|| $request->getSchemeAndHttpHost() !== config('app.url'))
			{
				return $this->problem(503, 'temporarily_unavailable', $headers);
			}

			$authenticated = count($request->headers->all('authorization')) === 1
				&& hash_equals('Bearer ' . $key, (string) $request->header('Authorization'));
			$bucket = 'signup-api:' . ($authenticated ? 'signup' : hash('sha256', (string) $request->ip()));
			if (RateLimiter::hit($bucket, 60) > 120)
			{
				return $this->problem(429, 'rate_limited', $headers + ['Retry-After' => max(1, RateLimiter::availableIn($bucket))]);
			}
			if (!$authenticated)
			{
				return $this->problem(401, 'invalid_api_key', $headers + ['WWW-Authenticate' => 'Bearer']);
			}
			if (count($request->headers->all('content-type')) !== 1
				|| !preg_match('~\Aapplication/json(?:\s*;\s*charset=(?:utf-8|"utf-8"))?\z~i', (string) $request->header('Content-Type')))
			{
				return $this->problem(415, 'unsupported_media_type', $headers);
			}

			// Decode the original bytes. Web input trimming must not change replay identity.
			$body = json_decode($request->getContent(), false, 8);
			$status = $request->routeIs('ribbon.link-status');
			if (!isset($headers['TG-Request-Id']) || $request->getQueryString() !== null || !is_object($body)
				|| ($status ? (array) $body !== [] : !$this->valid((array) $body)))
			{
				return $this->problem(400, 'invalid_request', $headers);
			}

			$result = $status ? ['usable' => RibbonRegistration::usable(strtolower($id))]
				: RibbonRegistration::submit(strtolower($id), (array) $body);

			return response()->json($result, 200, $headers);
		}
		catch (\DomainException $error)
		{
			if (in_array($error->getMessage(), ['request_id_conflict', 'reconciliation_required'], true))
			{
				return $this->problem(409, $error->getMessage(), $headers);
			}
		}
		catch (\Throwable)
		{
			// Exception messages and SQL bindings may contain private registration data.
		}

		return $this->problem(503, 'temporarily_unavailable', $headers);
	}

	private function valid(array $data): bool
	{
		$data += ['dry_run' => false];
		if (count($data) !== 7 || !is_bool($data['dry_run']) || !is_int($data['event_id'] ?? null) || $data['event_id'] < 0)
		{
			return false;
		}
		foreach (['email_address', 'first_name', 'last_name', 'event_name', 'accepted_at'] as $field)
		{
			if (!is_string($data[$field] ?? null) || !preg_match('/\S/u', $data[$field]) || str_contains($data[$field], "\0"))
			{
				return false;
			}
		}

		$format = 'Y-m-d\TH:i:s.u\Z';
		$instant = DateTimeImmutable::createFromFormat('!' . $format, $data['accepted_at']);
		return $instant && $instant->format($format) === $data['accepted_at']
			&& validator($data, ['email_address' => 'email|max:255', 'first_name' => 'max:255', 'last_name' => 'max:255'])->passes();
	}

	private function problem(int $status, string $code, array $headers): JsonResponse
	{
		$title = Response::$statusTexts[$status];
		return response()->json([
			'type' => 'about:blank', 'title' => $title, 'status' => $status, 'code' => $code, 'detail' => $title,
		], $status, $headers + ['Content-Type' => 'application/problem+json']);
	}
}
