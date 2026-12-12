<?php

use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Role;

test('the super admin role is created only once', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RoleSeeder::class);

    expect(Role::where('name', 'super_admin')->where('guard_name', 'web')->count())->toBe(1);
});
