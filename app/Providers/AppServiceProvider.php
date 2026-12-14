<?php

namespace App\Providers;

use App\Models\QuestLog;
use App\Observers\QuestLogObserver;
use Illuminate\Auth\Events\Login;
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

		Event::listen(Login::class, function (Login $login) {
			if ($login->guard === 'web')
			{
				session()->put('hero.setup', $login->user->setup_invitation_id);
			}
		});

		// Register custom Blade components
		Blade::component('date-user-time-zone', DateUserTimeZone::class);
	}
}
