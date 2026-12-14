<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createDashboardCompany('Alfa', CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]));

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard sends the chart data', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createDashboardCompany('Alfa', CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]));

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('companies')
            ->has('kpis', 4)
            ->has('moduleCompliance', 6)
            ->has('incidents', 6)
            ->has('riskLevels', 3)
            ->has('exams', 4)
        );
});

/**
 * Creates a company with the minimum required data.
 */
function createDashboardCompany(string $name, CIIU $ciiu): Company
{
    return Company::forceCreate([
        'name' => $name,
        'slug' => str($name)->slug()->toString(),
        'ruc' => fake()->unique()->numerify('#############'),
        'ciiu_id' => $ciiu->id,
    ]);
}

test('the dashboard selects the first company by default', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $firstCompany = createDashboardCompany('Alfa', $ciiu);
    createDashboardCompany('Beta', $ciiu);

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('companies', 2)
            ->where('selectedCompanyId', $firstCompany->id)
        );
});

test('the dashboard selects the requested company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    createDashboardCompany('Alfa', $ciiu);
    $secondCompany = createDashboardCompany('Beta', $ciiu);

    $this->get(route('dashboard', ['company' => $secondCompany->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCompanyId', $secondCompany->id)
        );
});

test('the dashboard rejects an unknown company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createDashboardCompany('Alfa', CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]));

    $this->get(route('dashboard', ['company' => 999]))
        ->assertSessionHasErrors('company');
});
