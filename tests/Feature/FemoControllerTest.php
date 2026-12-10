<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates a company with the given employee first names.
 *
 * @param  list<string>  $firstNames
 */
function createFemoCompany(string $slug, string $name, array $firstNames): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    $company = Company::forceCreate([
        'name' => $name,
        'slug' => $slug,
        'ruc' => str_pad((string) crc32($slug), 13, '0', STR_PAD_LEFT),
        'ciiu_id' => $ciiu->id,
    ]);

    foreach ($firstNames as $index => $firstName) {
        Employee::forceCreate([
            'first_name' => $firstName,
            'last_name' => 'Pérez',
            'id_card' => sprintf('%010d', $company->id * 1000 + $index),
            'birthday' => '1990-01-01',
            'company_id' => $company->id,
        ]);
    }

    return $company;
}

test('guests are redirected to the login page', function () {
    $this->get(route('femo.index'))->assertRedirect(route('login'));
});

test('the employees of the first company by name are listed by default', function () {
    $this->actingAs(User::factory()->create());
    createFemoCompany('zeta', 'Zeta', ['Zoila']);
    createFemoCompany('alfa', 'Alfa', ['Carlos', 'Ana']);

    $this->get(route('femo.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('femo/index')
            ->where('company.slug', 'alfa')
            ->missing('data')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('data.data.0.full_name', 'Ana Pérez')
                ->where('data.data.1.full_name', 'Carlos Pérez')
                ->where('data.meta.total', 2)
            )
        );
});

test('the employees of the selected company are listed with the filters applied', function () {
    $this->actingAs(User::factory()->create());
    createFemoCompany('alfa', 'Alfa', ['Ana']);
    createFemoCompany('zeta', 'Zeta', ['Zoila', 'Bruno']);

    $this->get(route('femo.index', ['company' => 'zeta', 'search' => 'zoila']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('company.slug', 'zeta')
            ->where('filters.search', 'zoila')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('data.data', 1)
                ->where('data.data.0.full_name', 'Zoila Pérez')
            )
        );
});
