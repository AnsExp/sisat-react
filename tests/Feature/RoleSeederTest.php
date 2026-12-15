<?php

use App\Enums\CompanyRole;
use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Whether the user can do it while working on the company.
 */
function canInCompany(User $user, string $permission, Company $company): bool
{
    setPermissionsTeamId($company->id);
    $user->unsetRelation('roles')->unsetRelation('permissions');
    $can = $user->can($permission);
    setPermissionsTeamId(null);

    return $can;
}

function createRoleCompany(string $slug): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    return Company::forceCreate(['name' => ucfirst($slug), 'slug' => $slug, 'ruc' => str_pad((string) crc32($slug), 13, '0'), 'ciiu_id' => $ciiu->id]);
}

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

test('every permission of the dictionary is created once', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RoleSeeder::class);

    expect(Permission::where('guard_name', 'web')->orderBy('name')->pluck('name')->all())
        ->toBe(collect(config('segsa_permission'))->sort()->values()->all());
});

test('every role gets exactly its permissions, all of them from the dictionary', function (CompanyRole $role) {
    $this->seed(RoleSeeder::class);

    expect(array_diff($role->permissions(), config('segsa_permission')))->toBeEmpty()
        ->and(Role::findByName($role->value, 'web')->permissions->pluck('name')->sort()->values()->all())
        ->toBe(collect($role->permissions())->sort()->values()->all());
})->with(CompanyRole::cases());

test('the confidential sisat and the medical data are only for the medical role', function () {
    $medicalOnly = ['read.sisat-confidential', 'update.vital-signs', 'read.femo', 'store.femo', 'read.medical-documents', 'read.employee-vulnerabilities', 'update.employee-vulnerabilities'];

    foreach ($medicalOnly as $permission) {
        expect(CompanyRole::MEDICAL->permissions())->toContain($permission)
            ->and(CompanyRole::MANAGER->permissions())->not->toContain($permission)
            ->and(CompanyRole::MONITOR->permissions())->not->toContain($permission);
    }
});

test('a user has the permissions of their roles in the company they work on', function () {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    $mining = createRoleCompany('minera');
    $clinic = createRoleCompany('clinica');
    $factory = createRoleCompany('fabrica');
    assignCompanyRole($user, $mining, 'monitor');
    assignCompanyRole($user, $clinic, 'medical');
    assignCompanyRole($user, $factory, 'monitor');
    assignCompanyRole($user, $factory, 'medical');

    expect(canInCompany($user, 'update.sisat-security', $mining))->toBeTrue()
        ->and(canInCompany($user, 'update.vital-signs', $mining))->toBeFalse()
        ->and(canInCompany($user, 'update.vital-signs', $clinic))->toBeTrue()
        ->and(canInCompany($user, 'update.sisat-security', $clinic))->toBeFalse()
        ->and(canInCompany($user, 'update.sisat-security', $factory))->toBeTrue()
        ->and(canInCompany($user, 'update.vital-signs', $factory))->toBeTrue()
        ->and(canInCompany($user, 'update.employees', $factory))->toBeFalse();
});

test('the super admin has every permission in every company', function () {
    $this->seed(RoleSeeder::class);
    $superAdmin = User::factory()->superAdmin()->create();
    $company = createRoleCompany('minera');

    foreach (config('segsa_permission') as $permission) {
        expect(canInCompany($superAdmin, $permission, $company))->toBeTrue();
    }
});
