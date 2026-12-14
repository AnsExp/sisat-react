<?php

use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Role;

test('the company roles are created once and without company', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RoleSeeder::class);

    expect(Role::whereNull('company_id')->where('guard_name', 'web')->orderBy('name')->pluck('name')->all())
        ->toBe(['manager', 'medical', 'monitor']);
});

test('the super admin is not seeded as a role', function () {
    $this->seed(RoleSeeder::class);

    expect(Role::where('name', 'super_admin')->exists())->toBeFalse();
});
