<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	public function up(): void
	{
		if (!Schema::hasTable('ribbon_requests'))
		{
			Schema::create('ribbon_requests', function (Blueprint $table) {
				$table->char('caller', 64);
				$table->uuid('request_id');
				$table->primary(['caller', 'request_id']);
				$table->char('fingerprint', 64);
				$table->text('result')->nullable();
				$table->dateTime('replay_until', 6)->nullable()->index();
				$table->string('link_type', 16)->nullable();
				$table->char('token_hash', 64)->nullable();
			});
		}

		if (!Schema::hasColumn('invitations', 'signup_details'))
		{
			Schema::table('invitations', fn (Blueprint $table) => $table->text('signup_details')->nullable());
		}
	}

	public function down(): void
	{
		// Preserve request identities and live invitation details across release rollbacks.
	}
};
