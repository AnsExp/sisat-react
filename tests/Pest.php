<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Gives the user the role (created when missing, common to every company)
 * in the given company, and lets the current company resolve the
 * permissions again.
 */
function assignCompanyRole(User $user, Company $company, string $role): void
{
    Role::findOrCreate($role, 'web');

    setPermissionsTeamId($company->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    $user->unsetRelation('roles');
}

/**
 * A company with a low-risk CIIU, named as given and with its slug.
 */
function createRoleCompany(string $name): Company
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
