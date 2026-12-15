<?php

namespace Database\Seeders;

use App\Enums\CompanyRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Seed the roles of the system and their permissions. It can be run
     * again without duplicating them, and then the roles get exactly the
     * permissions of CompanyRole::permissions().
     *
     * The permissions are the dictionary of config/segsa_permission.php.
     * The roles are common to every company (without company) and are
     * assigned to a user in each company. The super admin is not a role but
     * the "is_super_admin" flag of the user.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (config('segsa_permission') as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (CompanyRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web')->syncPermissions($role->permissions());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
