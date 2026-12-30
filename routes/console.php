<?php

use App\Services\RibbonAwards;
use App\Models\User;
use App\Services\RibbonQuest;
use App\Services\RibbonRegistration;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Inspiring;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

$canExpireRibbonReplays = fn (): bool => filled(config('services.signup.origin')) && Schema::hasTable('ribbon_requests');

Artisan::command('hero:expire-ribbon-replays', function () use ($canExpireRibbonReplays): int {
	if (!$canExpireRibbonReplays()) {
		$this->error('Ribbon replay cleanup requires a Signup origin and the ribbon_requests table.');

		return Command::FAILURE;
	}

	RibbonRegistration::clearExpiredResults();

	return Command::SUCCESS;
})->purpose('Clear expired Signup ribbon replay results')
	->hourly()->name('hero:expire-ribbon-replays')->when($canExpireRibbonReplays);

Artisan::command('inspire', function()
{
	$this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('hero:check-readiness', function () {
	foreach (['users', 'roles', 'quests'] as $table) {
		// Exercise the migrated schema using the same connection that serves writes.
		DB::table($table)->useWritePdo()->exists();
	}

	$this->info('Hero database ready.');
})->purpose('Verify the migrated Hero database is reachable through the writer');

Artisan::command('hero:setup-ribbon-quest', function (): int {
	$quest = RibbonQuest::setup();
	$this->info('Ribbon quest ready. Staff editor: ' . route('quests.edit', $quest, false));

	return Command::SUCCESS;
})->purpose('Provision the Signup ribbon quest and its initial reward without resetting edits');

Artisan::command('hero:bootstrap-admin', function(): int
{
	if (config('app.env') !== 'local' || !app()->environment('local') || app()->configurationIsCached())
	{
		$this->error('Administrator bootstrap requires an uncached local environment.');

		return Command::FAILURE;
	}

	// Read raw environment strings so passwords retain whitespace and reserved value spellings.
	$environment = Env::getRepository();
	$email = $environment->get('BOOTSTRAP_ADMIN_EMAIL');
	$password = $environment->get('BOOTSTRAP_ADMIN_PASSWORD');

	if ($email === null || $email === '' || $password === null || $password === '')
	{
		$this->info('Administrator bootstrap skipped. Both environment settings are required.');

		return Command::SUCCESS;
	}

	if (filter_var($email, FILTER_VALIDATE_EMAIL) === false)
	{
		$this->error('BOOTSTRAP_ADMIN_EMAIL must be a valid email address.');

		return Command::FAILURE;
	}

	try
	{
		if (User::query()->useWritePdo()->where('email', $email)->exists())
		{
			$this->info('An account already exists. Administrator bootstrap skipped.');

			return Command::SUCCESS;
		}

		if (User::query()->useWritePdo()->exists())
		{
			$this->error('Administrator bootstrap requires an empty users table to create the first account.');

			return Command::FAILURE;
		}

		$hasher = Hash::driver();

		if ($hasher instanceof BcryptHasher && strlen($password) > 72)
		{
			$this->error('BOOTSTRAP_ADMIN_PASSWORD must be 72 bytes or fewer when using bcrypt.');

			return Command::FAILURE;
		}

		DB::transaction(function() use ($email, $password, $hasher): void
		{
			Role::query()->firstOrCreate(['name' => 'hero', 'guard_name' => 'web']);
			$admin = Role::query()->firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

			$user = new User([
				'name' => 'Admin',
				'email' => $email,
				'password' => $hasher->make($password),
				'timezone' => 'UTC',
			]);
			$user->email_verified_at = now();
			$user->save();
			$user->assignRole($admin);
			RibbonAwards::claim($user);
		});
	}
	catch (QueryException)
	{
		$this->error('Administrator bootstrap failed due to a database error.');

		return Command::FAILURE;
	}

	$this->info('Administrator account created.');

	return Command::SUCCESS;
})->purpose('Create a verified administrator from local environment settings after migrations');
