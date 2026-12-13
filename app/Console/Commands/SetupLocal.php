<?php

namespace App\Console\Commands;

use Database\Seeders\CreateDefaultRolesAndPermissionsSeeder;
use Database\Seeders\HeroRegistrationQuestSeeder;
use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;

class SetupLocal extends Command
{
	protected $signature = 'hero:setup-local';

	protected $description = 'Initialize and provision the configured local Hero installation';

	public function handle(): int
	{
		if (config('app.env') !== 'local' || !$this->laravel->environment('local')
			|| $this->laravel->configurationIsCached())
		{
			$this->error('Local setup requires APP_ENV=local and an uncached Laravel configuration.');

			return self::FAILURE;
		}

		if (!$this->ensureApplicationKey())
		{
			$this->error('Could not initialize the local application key.');

			return self::FAILURE;
		}

		$connection = DB::connection();
		$defaultSqlite = database_path('database.sqlite');

		if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === $defaultSqlite
			&& !file_exists($defaultSqlite) && !touch($defaultSqlite))
		{
			$this->error('Could not create the default local SQLite database.');

			return self::FAILURE;
		}

		$result = $this->call('migrate', ['--no-interaction' => true]);
		if ($result !== self::SUCCESS)
		{
			return $result;
		}

		if ($connection->table('users')->useWritePdo()->exists())
		{
			$this->info('Existing accounts found. Local default provisioning skipped.');
		}
		else
		{
			$connection->transaction(function(): void
			{
				app(CreateDefaultRolesAndPermissionsSeeder::class)->run();
				app(HeroRegistrationQuestSeeder::class)->run();
			});
		}

		return $this->call('hero:bootstrap-admin');
	}

	private function ensureApplicationKey(): bool
	{
		if ((string) config('app.key') !== '')
		{
			return true;
		}

		$file = @fopen($this->laravel->environmentFilePath(), 'r+b');
		if ($file === false)
		{
			return false;
		}

		try
		{
			if (!flock($file, LOCK_EX) || ($contents = stream_get_contents($file)) === false)
			{
				return false;
			}

			$key = Dotenv::parse($contents)['APP_KEY'] ?? '';
			if (in_array(strtolower($key), ['', 'null', '(null)', 'empty', '(empty)'], true))
			{
				$key = 'base64:' . base64_encode(Encrypter::generateKey(config('app.cipher')));
				$line = 'APP_KEY=' . $key;
				$updated = preg_replace('/^[ \t]*(?:export[ \t]+)?APP_KEY[ \t]*=[^\r\n]*/m', $line, $contents, -1, $count);
				if ($count === 0)
				{
					$newline = str_contains($contents, "\r\n") ? "\r\n" : "\n";
					$separator = $contents === '' || str_ends_with($contents, "\n") ? '' : $newline;
					$updated = $contents . $separator . $line . $newline;
				}

				if (!rewind($file) || fwrite($file, $updated) !== strlen($updated) || !ftruncate($file, strlen($updated)))
				{
					return false;
				}
			}

			config(['app.key' => $key]);

			return true;
		}
		finally
		{
			fclose($file);
		}
	}
}
