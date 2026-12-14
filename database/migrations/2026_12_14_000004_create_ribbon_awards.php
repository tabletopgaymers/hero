<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	public function up(): void
	{
		// One lockable address even before account creation. Keep ownership after deletion.
		if (!Schema::hasTable('ribbon_recipients'))
		{
			Schema::create('ribbon_recipients', function (Blueprint $table) {
				$table->id();
				$table->string('email')->unique();
				$table->char('environment_key', 64)->nullable();
				$table->unsignedBigInteger('user_id')->nullable()->index();
			});
		}

		if (!Schema::hasTable('ribbon_awards'))
		{
			Schema::create('ribbon_awards', function (Blueprint $table) {
				$table->id();
				$table->foreignId('recipient_id')->constrained('ribbon_recipients');
				$table->unsignedBigInteger('event_id');
				$table->text('event_name');
				$table->dateTime('accepted_at', 6);
				$table->unsignedInteger('xp');
				// Neither user deletion nor cascading log deletion may reopen an entitlement.
				$table->unsignedBigInteger('user_id')->nullable();
				$table->unsignedBigInteger('quest_log_id')->nullable()->unique();
				$table->boolean('needs_review')->default(false);
				$table->unique(['recipient_id', 'event_id']);
				$table->unique(['user_id', 'event_id']);
			});
		}
	}

	public function down(): void
	{
		// Keep duplicate protection and pending credit across release rollbacks.
	}
};
