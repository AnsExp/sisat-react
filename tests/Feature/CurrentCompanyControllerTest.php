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

test('users can switch the current company', function () {
    $this->actingAs(User::factory()->create());
    createCurrentCompany('Alfa');
    $beta = createCurrentCompany('Beta');

    $this->from(route('dashboard'))
        ->put(route('current-company.update', $beta))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('current_company_id', $beta->id);
});

test('switching to an unknown company returns 404', function () {
    $this->actingAs(User::factory()->create());

    $this->put(route('current-company.update', 'no-existe'))
        ->assertNotFound();
});
