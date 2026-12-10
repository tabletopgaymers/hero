<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
	public function up(): void
	{
		$roles = DB::table(config('permission.table_names.roles'));
		$hero = ['name' => 'hero', 'guard_name' => 'web'];

		if ($roles->where($hero)->exists())
		{
			return;
		}

		$timestamp = now();

		$roles->insert($hero + [
			'created_at' => $timestamp,
			'updated_at' => $timestamp,
		]);
	}

	public function down(): void
	{
		// Keep the role because it may predate this migration or have user assignments.
	}
};
