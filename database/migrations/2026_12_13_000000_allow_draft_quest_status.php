<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
	public function up(): void
	{
		$connection = DB::connection($this->getConnection());
		if (!in_array($connection->getDriverName(), ['mysql', 'mariadb'], true))
		{
			return;
		}

		$schema = $connection->getSchemaBuilder();
		$table = $connection->getSchemaGrammar()->wrapTable('quests');
		$status = $connection->selectOne("SHOW FULL COLUMNS FROM {$table} WHERE Field = 'status'", [], false);

		if ($status?->Type !== "enum('Active','Archived')")
		{
			return;
		}

		$default = match ($status->Default) {
			'Active', "'Active'" => 'Active',
			'Archived', "'Archived'" => 'Archived',
			null, 'NULL' => null,
			default => throw new LogicException('The legacy quest status default was not recognized.'),
		};

		$schema->table('quests', function (Blueprint $table) use ($status, $default): void {
			// Appending Draft preserves the existing enum order and values.
			$table->enum('status', ['Active', 'Archived', 'Draft'])
				->nullable($status->Null === 'YES')
				->default($default)
				->collation($status->Collation)
				->comment($status->Comment)
				->change();
		});
	}

	public function down(): void
	{
		// Keep Draft available so rolling back does not invalidate stored quests.
	}
};
