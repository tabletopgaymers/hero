<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use LogicException;

class StageRolesSeeder extends Seeder
{
	public function run(): void
	{
		if (config('app.env') !== 'stage' || !app()->environment('stage')) {
			throw new LogicException('Stage roles may only be seeded in a Stage environment.');
		}

		$this->call(CreateDefaultRolesAndPermissionsSeeder::class);
	}
}
