<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	public function up(): void
	{
		Schema::create('onboarding_links', function (Blueprint $table) {
			$table->id();
			$table->foreignId('user_id')->constrained()->cascadeOnDelete();
			$table->char('environment_key', 64);
			$table->unique(['user_id', 'environment_key']);
			$table->string('purpose', 16);
			$table->char('binding', 64);
			$table->unsignedBigInteger('invitation_id')->nullable();
			$table->char('token_hash', 64)->unique();
			$table->text('token');
			$table->dateTime('issued_at', 6);
			$table->dateTime('expires_at', 6);
			$table->dateTime('consumed_at', 6)->nullable();
		});
	}

	public function down(): void
	{
		Schema::dropIfExists('onboarding_links');
	}
};
