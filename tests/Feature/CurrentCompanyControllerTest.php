<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;

function createCurrentCompany(string $name): Company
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

test('guests cannot switch the current company', function () {
    $company = createCurrentCompany('Alfa');

    $this->put(route('current-company.update', $company))
        ->assertRedirect(route('login'));
});

test('users can switch to a company where they have a role', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, createCurrentCompany('Alfa'), 'medico');
    $beta = createCurrentCompany('Beta');
    assignCompanyRole($user, $beta, 'tecnico');

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('current-company.update', $beta))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('current_company_id', $beta->id);
});

test('switching to a company without a role returns 404', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, createCurrentCompany('Alfa'), 'medico');
    $beta = createCurrentCompany('Beta');

    $this->actingAs($user)
        ->put(route('current-company.update', $beta))
        ->assertNotFound();

    $this->assertFalse(session()->has('current_company_id'));
});

test('switching to an unknown company returns 404', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->put(route('current-company.update', 'no-existe'))
        ->assertNotFound();
});
