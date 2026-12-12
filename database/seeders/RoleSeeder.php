<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Seed the roles of the system. It can be run again without duplicating them.
     */
    public function run(): void
    {
        // Full access to the system (see Gate::before in AppServiceProvider).
        Role::findOrCreate('super_admin', 'web');
    }
}
