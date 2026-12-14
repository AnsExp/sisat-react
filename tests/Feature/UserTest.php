<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;

function createUserCompany(string $name): Company
{
    $ciiu = CIIU::firstOrCreate(
        ['code' => 'A0111'],
        ['description' => 'Cultivo', 'level' => RiskLevel::LOW],
    );

    return Company::forceCreate([
        'name' => $name,
        'slug' => str($name)->slug()->toString(),
        'ruc' => fake()->unique()->numerify('#############'),
        'ciiu_id' => $ciiu->id,
    ]);
}

test('a user has a role only in the company where it was assigned', function () {
    $user = User::factory()->create();
    $alfa = createUserCompany('Alfa');
    $beta = createUserCompany('Beta');
    assignCompanyRole($user, $alfa, 'manager');
    assignCompanyRole($user, $beta, 'medical');

    expect($user->hasRoleInCompany('manager', $alfa))->toBeTrue()
        ->and($user->hasRoleInCompany('manager', $beta))->toBeFalse()
        ->and($user->hasRoleInCompany('medical', $alfa))->toBeFalse();
});

test('a role of another user does not count', function () {
    $alfa = createUserCompany('Alfa');
    assignCompanyRole(User::factory()->create(), $alfa, 'manager');

    expect(User::factory()->create()->hasRoleInCompany('manager', $alfa))->toBeFalse();
});

test('each role method checks its own role in the company', function (string $role, string $method) {
    $user = User::factory()->create();
    $alfa = createUserCompany('Alfa');
    assignCompanyRole($user, $alfa, $role);

    $methods = ['isManager', 'isMonitor', 'isMedical'];

    foreach ($methods as $otherMethod) {
        expect($user->{$otherMethod}($alfa))->toBe($otherMethod === $method);
    }

    expect($user->{$method}(createUserCompany('Beta')))->toBeFalse();
})->with([
    'manager' => ['manager', 'isManager'],
    'monitor' => ['monitor', 'isMonitor'],
    'medical' => ['medical', 'isMedical'],
]);

test('only users with the flag are super admins', function () {
    expect(User::factory()->superAdmin()->create()->isSuperAdmin())->toBeTrue()
        ->and(User::factory()->create()->isSuperAdmin())->toBeFalse();
});
