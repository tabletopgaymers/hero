<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class TurnstileVerification
{
	public const FIELD = 'cf-turnstile-response';
	public const ACTION = 'register';
	private const UNAVAILABLE = 'The security check is temporarily unavailable. Please try again.';
	private const RETRY = 'The security check did not pass. Complete the new check and try again.';

	// Cloudflare's documented public test keys.
	private const TEST_SITE_KEYS = [
		'1x00000000000000000000AA', '2x00000000000000000000AB', '1x00000000000000000000BB',
		'2x00000000000000000000BB', '3x00000000000000000000FF',
	];
	private const TEST_SECRET_KEYS = [
		'1x0000000000000000000000000000000AA', '2x0000000000000000000000000000000AA',
		'3x0000000000000000000000000000000AA',
	];

	public function isReady(): bool
	{
		$siteKey = config('services.turnstile.site_key');
		$secret = config('services.turnstile.secret_key');

		if (!is_string($siteKey) || trim($siteKey) === '' || !is_string($secret) || trim($secret) === '')
		{
			return false;
		}

		return $this->isLocal() || ($this->expectedHostname() !== null
			&& !in_array(trim($siteKey), self::TEST_SITE_KEYS, true)
			&& !in_array(trim($secret), self::TEST_SECRET_KEYS, true));
	}

	public function assertReady(): void
	{
		if (!$this->isReady())
		{
			throw ValidationException::withMessages([self::FIELD => self::UNAVAILABLE]);
		}
	}

	public function verify(string $token): void
	{
		$this->assertReady();

		$result = null;
		try
		{
			$response = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(5)
				->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
					'secret' => config('services.turnstile.secret_key'),
					'response' => $token,
				]);
			$result = $response->successful() ? $response->json() : null;
		}
		catch (ConnectionException)
		{
			// Avoid reporting the verification request, which contains sensitive values.
		}

		$success = is_array($result) ? ($result['success'] ?? null) : null;
		if ($success === true
			&& ($this->isLocal() || ($result['hostname'] ?? null) === $this->expectedHostname())
			&& $this->matchesAction($result))
		{
			return;
		}

		$codes = is_array($result) ? (array) ($result['error-codes'] ?? []) : [];
		$unavailable = !is_bool($success)
			|| in_array('internal-error', $codes, true)
			|| in_array('invalid-input-secret', $codes, true)
			|| in_array('missing-input-secret', $codes, true);

		throw ValidationException::withMessages([self::FIELD => $unavailable ? self::UNAVAILABLE : self::RETRY]);
	}

	private function matchesAction(array $result): bool
	{
		if (array_key_exists('action', $result))
		{
			return $result['action'] === self::ACTION;
		}

		// Cloudflare's public test responses may omit the action.
		return $this->isLocal()
			&& in_array(config('services.turnstile.site_key'), self::TEST_SITE_KEYS, true)
			&& in_array(config('services.turnstile.secret_key'), self::TEST_SECRET_KEYS, true);
	}

	private function isLocal(): bool
	{
		$environments = ['local', 'testing'];
		$runtime = Env::getRepository()->get('APP_ENV');

		return in_array(config('app.env'), $environments, true)
			&& app()->environment(...$environments)
			&& ($runtime === null || in_array($runtime, $environments, true));
	}

	private function expectedHostname(): ?string
	{
		$url = config('app.url');
		$host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;

		return is_string($host) && $host !== '' ? $host : null;
	}
}
