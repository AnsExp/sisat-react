<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates a company with the minimum required data.
 */
function createAssignableCompany(string $name): Company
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

test('users without a role in any company see the forbidden page', function () {
    $this->actingAs(User::factory()->create());
    createAssignableCompany('Alfa');

    $this->get(route('dashboard'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/forbidden')
            ->where('message', 'No tienes una empresa asignada. Pide a un administrador que te asigne una para acceder al sistema.')
        );
});

test('users without a company get a json 403 on json requests', function () {
    $this->actingAs(User::factory()->create());

    $this->getJson(route('dashboard'))
        ->assertForbidden()
        ->assertJsonPath('message', 'No tienes una empresa asignada. Pide a un administrador que te asigne una para acceder al sistema.');
});

test('users with a role in a company can open the system pages', function () {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    assignCompanyRole($user, createAssignableCompany('Alfa'), 'manager');

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

test('super admins can open the system pages without a role', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createAssignableCompany('Alfa');

    $this->get(route('dashboard'))->assertOk();
});

test('users without a company can still open their account settings', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('the company is resolved again on every request', function () {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    $company = createAssignableCompany('Alfa');

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();

    assignCompanyRole($user, $company, 'manager');

    $this->get(route('dashboard'))->assertOk();
});
