<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CreateDefaultRolesAndPermissionsSeeder extends Seeder
{
	/**
	 * Run the database seeds.
	 *
	 * @return void
	 */
	public function run()
	{
		// Create Roles
		$roleAdmin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
		$roleManager = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
		Role::firstOrCreate(['name' => 'hero', 'guard_name' => 'web']);

		// Create Permissions (adjust as needed)
		$permissionCreateUser = Permission::firstOrCreate(['name' => 'create-users', 'guard_name' => 'web']);
		$permissionEditUsers = Permission::firstOrCreate(['name' => 'edit-users', 'guard_name' => 'web']);
		$permissionDeleteUsers = Permission::firstOrCreate(['name' => 'delete-users', 'guard_name' => 'web']);

		// Assign Permissions to Roles (customize as needed)
		$roleAdmin->givePermissionTo([$permissionCreateUser, $permissionEditUsers, $permissionDeleteUsers]);
		$roleManager->givePermissionTo($permissionEditUsers);

	}
}
