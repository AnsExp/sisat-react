<?php

namespace Database\Seeders;

use App\Enums\CompanyRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Seed the roles of the system. It can be run again without duplicating them.
     *
     * The roles are common to every company (without company) and are
     * assigned to a user in each company. The super admin is not a role but
     * the "is_super_admin" flag of the user.
     */
    public function run(): void
    {
        foreach (CompanyRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }
    }
}
