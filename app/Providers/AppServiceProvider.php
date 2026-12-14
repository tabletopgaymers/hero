<?php

namespace App\Providers;

use App\Models\QuestLog;
use App\Observers\QuestLogObserver;
use App\Notifications\HeroInvitation;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\ConfigurationUrlParser;
use Symfony\Component\Mailer\Exception\TransportException;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use App\View\Components\DateUserTimeZone;

class AppServiceProvider extends ServiceProvider
{
	/**
	 * Register any application services.
	 */
	public function register(): void
	{
		if (config('app.env') !== 'stage') {
			return;
		}

		$default = 'array';
		$transport = ['transport' => 'array'];
		if (config('mail.stage_capture.enabled') === true) {
			$username = config('mail.stage_capture.username');
			$password = config('mail.stage_capture.password');
			if (!is_string($username) || in_array(trim($username), ['', '0'], true)
				|| !is_string($password) || in_array(trim($password), ['', '0'], true)) {
				throw new \RuntimeException('Hero Stage Mailpit credentials are missing.');
			}

			$default = 'smtp';
			$transport = [
				'transport' => 'smtp',
				'scheme' => 'smtps',
				'host' => 'smtp-testmail.tabletopgaymers.org',
				'port' => 1025,
				'username' => $username,
				'password' => $password,
				'timeout' => 10,
			];
		}

		// Stage may only use the selected capture transport, including named mailers.
		config([
			'mail.default' => $default,
			'mail.mailers' => [$default => $transport],
			'mail.from' => ['address' => 'hero@example.invalid', 'name' => 'Hero Stage'],
		]);
	}

	/**
	 * Bootstrap any application services.
	 */
	public function boot(): void
	{
		// Register QuestLog observer
		QuestLog::observe(QuestLogObserver::class);

		// Stop before rendering a private URL, even if logging is only a fallback.
		Event::listen(NotificationSending::class, function (NotificationSending $event) {
			if ($event->channel === 'mail' && ($event->notification instanceof HeroInvitation
				|| $event->notification instanceof VerifyEmail || $event->notification instanceof ResetPassword)
				&& !$this->privateMailer(config('mail.default')))
			{
				throw new TransportException('Private mail delivery is unavailable.');
			}
		});

		Event::listen(Login::class, function (Login $login) {
			if ($login->guard === 'web')
			{
				session()->put('hero.setup', $login->user->setup_invitation_id);
			}
		});

		VerifyEmail::createUrlUsing(fn ($user) => rtrim(config('app.url'), '/') .
			URL::temporarySignedRoute('verification.verify', now()->addMinutes(config('auth.verification.expire', 60)), [
				'id' => $user->id, 'hash' => $user->emailChangeHash(),
			], absolute: false));

		// Register custom Blade components
		Blade::component('date-user-time-zone', DateUserTimeZone::class);
	}

	private function privateMailer(?string $name, array $seen = []): bool
	{
		if (!$name || config('mail.driver') || isset($seen[$name]))
		{
			return false;
		}
		$seen[$name] = true;
		$mailer = config("mail.mailers.$name", []);
		$transport = $mailer['transport'] ?? null;
		if (isset($mailer['url']))
		{
			try
			{
				$mailer = (new ConfigurationUrlParser)->parseConfiguration($mailer);
				$transport = $mailer['driver'] ?? null;
			}
			catch (\InvalidArgumentException)
			{
				return false;
			}
		}

		if (in_array($transport, ['failover', 'roundrobin'], true))
		{
			foreach ($mailer['mailers'] ?? [] as $child)
			{
				if (!$this->privateMailer($child, $seen))
				{
					return false;
				}
			}
			return !empty($mailer['mailers']);
		}

		// Only Hero's configured delivery and capture transports may receive credentials.
		return in_array($transport, ['smtp', 'array', 'microsoft-graph', 'ses', 'postmark', 'resend', 'sendmail'], true);
	}
}
