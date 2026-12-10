<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CreateDefaultRolesAndPermissionsSeeder extends Seeder
{
	public function run(): void
	{
		$admin = Role::query()->firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
		$manager = Role::query()->firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
		Role::query()->firstOrCreate(['name' => 'hero', 'guard_name' => 'web']);

		$createUsers = Permission::query()->firstOrCreate(['name' => 'create-users', 'guard_name' => 'web']);
		$editUsers = Permission::query()->firstOrCreate(['name' => 'edit-users', 'guard_name' => 'web']);
		$deleteUsers = Permission::query()->firstOrCreate(['name' => 'delete-users', 'guard_name' => 'web']);

		$admin->givePermissionTo($createUsers, $editUsers, $deleteUsers);
		$manager->givePermissionTo($editUsers);
	}
}
