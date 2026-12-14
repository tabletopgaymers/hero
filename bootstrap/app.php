<?php

use App\Http\Middleware\EnsureCurrentSetup;
use App\Http\Middleware\LevelUpNotificationMiddleware;
use App\Http\Middleware\UnauthenticatedVerifyEmail;
use App\Services\TurnstileVerification;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Env;

$app = Application::configure(basePath: dirname(__DIR__))
	->withRouting(
		web: __DIR__ . '/../routes/web.php',
		commands: __DIR__ . '/../routes/console.php',
		health: '/up',
		then: function () {
			require __DIR__.'/../routes/release.php';
		},
	)
	->withMiddleware(function(Middleware $middleware)
	{
		$middleware->redirectGuestsTo(fn () => route('sign-in'));
		$middleware->web(append: [EnsureCurrentSetup::class]);
		$middleware->appendToGroup('auth', [
			Authenticate::class,
			LevelUpNotificationMiddleware::class,
		]);
		$middleware->alias([
			'unauthenticated.verify.email' => UnauthenticatedVerifyEmail::class,
		]);
	})
	->withExceptions(function(Exceptions $exceptions)
	{
		$exceptions->dontFlash([TurnstileVerification::FIELD]);
	})->create();

// Stop a stale cache from entering or leaving Stage before providers can act.
$app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
	$configured = $app['config']->get('app.env');
	$runtime = Env::getRepository()->get('APP_ENV');
	$effective = $app->environment();

	if ($app->make('config_loaded_from_cache') && $runtime !== null
		&& in_array('stage', [$configured, $runtime, $effective], true)
		&& ($runtime !== $configured || $runtime !== $effective)) {
		throw new RuntimeException('Hero release environment verification failed.');
	}
});

return $app;
