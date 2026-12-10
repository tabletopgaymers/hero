<?php

use Database\Seeders\CreateDefaultRolesAndPermissionsSeeder;
use Database\Seeders\HeroRegistrationQuestSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
	public function up(): void
	{
		DB::transaction(function(): void
		{
			app(HeroRegistrationQuestSeeder::class)->run();
			app(CreateDefaultRolesAndPermissionsSeeder::class)->run();
		});
	}

	public function down(): void
	{
		// These records and grants can predate the migration or be in active use.
	}
};
