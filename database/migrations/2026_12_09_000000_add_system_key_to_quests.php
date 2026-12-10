<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
		Schema::table('quests', function(Blueprint $table)
		{
			$table->unsignedBigInteger('user_id')->nullable()->change();
		});

		if (!Schema::hasColumn('quests', 'system_key'))
		{
			Schema::table('quests', function(Blueprint $table)
			{
				$table->string('system_key')->nullable();
			});
		}

		if (!Schema::hasIndex('quests', ['system_key'], 'unique'))
		{
			Schema::table('quests', function(Blueprint $table)
			{
				$table->unique('system_key');
			});
		}
	}

	public function down(): void
	{
		// Retain the identity and nullable author for the preserved system quest.
	}
};
