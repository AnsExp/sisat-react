<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates the given number of companies sharing one CIIU.
 */
function createCompanies(int $count): void
{
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    foreach (range(1, $count) as $number) {
        Company::forceCreate([
            'name' => sprintf('Empresa %02d', $number),
            'slug' => "empresa-{$number}",
            'ruc' => sprintf('%013d', $number),
            'ciiu_id' => $ciiu->id,
        ]);
    }
}

test('guests are redirected to the login page', function () {
    $this->get(route('companies.index'))->assertRedirect(route('login'));
});

test('companies are deferred and paginated', function () {
    $this->actingAs(User::factory()->create());
    config(['app.page_limit' => 15]);
    createCompanies(20);

    $this->get(route('companies.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('companies/index')
            ->missing('companies')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('companies.data', 15)
                ->where('companies.data.0.name', 'Empresa 01')
                ->where('companies.data.0.ciiu.code', 'A0111')
                ->where('companies.data.0.employees_count', 0)
                ->where('companies.meta.current_page', 1)
                ->where('companies.meta.last_page', 2)
                ->where('companies.meta.total', 20)
            )
        );
});

test('companies use their own page parameter', function () {
    $this->actingAs(User::factory()->create());
    config(['app.page_limit' => 15]);
    createCompanies(20);

    $this->get(route('companies.index', ['companies_page' => 2, 'page' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('companies.data', 5)
                ->where('companies.data.0.name', 'Empresa 16')
                ->where('companies.meta.current_page', 2)
            )
        );
});

test('a company is shown with its ciiu', function () {
    $this->actingAs(User::factory()->create());
    createCompanies(1);
    $company = Company::sole();

    $this->get(route('companies.show', $company))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('companies/show')
            ->where('company.id', $company->id)
            ->where('company.name', 'Empresa 01')
            ->where('company.ciiu.code', 'A0111')
            ->where('company.workspaces_count', 0)
            ->where('company.employees_count', 0)
            ->where('company.sisat_results_count', 0)
        );
});

test('a company can be created', function () {
    $this->actingAs(User::factory()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    $this->post(route('companies.store'), [
        'name' => 'Acme Industrial',
        'ruc' => '1790012345001',
        'ciiu' => ['code' => $ciiu->code],
        'email' => 'contacto@acme.com',
        'address' => 'Av. Amazonas',
    ])
        ->assertRedirect(route('companies.index'))
        ->assertSessionHasNoErrors();

    $company = Company::sole();

    expect($company->name)->toBe('Acme Industrial')
        ->and($company->slug)->toBe('acme-industrial')
        ->and($company->email)->toBe('contacto@acme.com')
        ->and($company->ciiu_id)->toBe($ciiu->id);
});

test('a company slug is unique even when names produce the same slug', function () {
    $this->actingAs(User::factory()->create());
    createCompanies(1);
    $ciiu = CIIU::sole();
    Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '1790012345001', 'ciiu_id' => $ciiu->id]);

    $this->post(route('companies.store'), [
        'name' => 'ACME!',
        'ruc' => '1790012345002',
        'ciiu' => ['code' => $ciiu->code],
        'email' => 'ventas@acme.com',
    ])->assertSessionHasNoErrors();

    expect(Company::where('name', 'ACME!')->value('slug'))->toBe('acme-2');
});

test('a company requires valid data', function () {
    $this->actingAs(User::factory()->create());
    createCompanies(1);
    $existing = Company::sole();

    $this->post(route('companies.store'), [
        'name' => '',
        'ruc' => '12345678901234',
        'ciiu' => ['code' => 'NO-EXISTE'],
        'email' => 'no-es-un-correo',
    ])->assertSessionHasErrors(['name', 'ruc', 'ciiu.code', 'email']);

    expect(Company::count())->toBe(1);
});
