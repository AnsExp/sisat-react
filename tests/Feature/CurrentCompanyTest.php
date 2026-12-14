<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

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

test('a user works only on the companies where they have a role, the first by name by default', function () {
    $user = User::factory()->create();
    createRoleCompany('Alfa');
    assignCompanyRole($user, createRoleCompany('Gamma'), 'medico');
    assignCompanyRole($user, createRoleCompany('Beta'), 'tecnico');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentCompany.name', 'Beta')
            ->where('allowedCompanies.0.name', 'Beta')
            ->where('allowedCompanies.1.name', 'Gamma')
            ->has('allowedCompanies', 2)
        );
});

test('a company selected in the session without a role falls back to the first allowed company', function () {
    $user = User::factory()->create();
    $alfa = createRoleCompany('Alfa');
    assignCompanyRole($user, createRoleCompany('Beta'), 'medico');

    $this->actingAs($user)
        ->withSession(['current_company_id' => $alfa->id])
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('currentCompany.name', 'Beta'));
});

test('super admins work on every company', function () {
    createRoleCompany('Beta');
    createRoleCompany('Alfa');

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentCompany.name', 'Alfa')
            ->has('allowedCompanies', 2)
        );
});

test('the roles of the user are the ones of the current company', function () {
    Route::middleware('web')->get('/_test/roles', fn () => request()->user()->getRoleNames());

    $user = User::factory()->create();
    $alfa = createRoleCompany('Alfa');
    $beta = createRoleCompany('Beta');
    assignCompanyRole($user, $alfa, 'medico');
    assignCompanyRole($user, $beta, 'tecnico');

    $this->actingAs($user)->get('/_test/roles')->assertExactJson(['medico']);

    // Every real request loads the user again; the test reuses the same instance.
    $user->unsetRelation('roles');

    $this->withSession(['current_company_id' => $beta->id])
        ->get('/_test/roles')
        ->assertExactJson(['tecnico']);
});
