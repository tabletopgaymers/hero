<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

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
