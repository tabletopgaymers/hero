<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	public function up(): void
	{
		if (!Schema::hasTable('ribbon_quest_rewards'))
		{
			Schema::create('ribbon_quest_rewards', function (Blueprint $table) {
				$table->foreignId('quest_id')->constrained('quests')->restrictOnDelete();
				$table->dateTime('effective_at', 6);
				$table->unsignedInteger('xp');
				$table->primary(['quest_id', 'effective_at']);
			});
		}
	}

	public function down(): void
	{
		// Delayed registrations still need the original reward after a release rollback.
	}
};
