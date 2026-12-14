<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	public function up(): void
	{
		Schema::table('users', function (Blueprint $table) {
			// Null means unknown history, never permission to replace a password.
			$table->boolean('ever_verified')->nullable();
		});

		DB::table('users')->whereNotNull('email_verified_at')->update(['ever_verified' => true]);

		Schema::create('invitations', function (Blueprint $table) {
			$table->id();
			$table->char('environment_key', 64);
			$table->string('email');
			// Keep the original binding even if that user is deleted.
			$table->unsignedBigInteger('user_id')->nullable();
			$table->string('origin', 16);
			$table->char('token_hash', 64)->unique();
			$table->text('token');
			$table->dateTime('issued_at');
			$table->dateTime('expires_at');
			$table->dateTime('revoked_at')->nullable();
			$table->dateTime('superseded_at')->nullable();
			$table->dateTime('accepted_at')->nullable();

			// One current invitation per address. Closed rows use NULL for history.
			$table->boolean('is_current')->nullable();
			$table->unique(['environment_key', 'email', 'is_current']);
		});
	}

	public function down(): void
	{
		Schema::dropIfExists('invitations');
		Schema::table('users', fn (Blueprint $table) => $table->dropColumn('ever_verified'));
	}
};
