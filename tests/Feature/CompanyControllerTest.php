<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Legal representative data as the company form sends it.
 *
 * @param  array<string, string|null>  $overrides
 * @return array<string, string|null>
 */
function legalRepresentative(array $overrides = []): array
{
    return [
        'full_name' => 'María  Fernanda Andrade',
        'id_card' => validIdCard(1),
        'position' => 'Gerente general',
        'email' => 'gerencia@acme.com',
        'phone' => '0991234567',
        'appointed_at' => '2024-03-01',
        ...$overrides,
    ];
}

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
    $this->actingAs(User::factory()->superAdmin()->create());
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
    $this->actingAs(User::factory()->superAdmin()->create());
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

test('showing a company makes it the current company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(2);
    $company = Company::where('slug', 'empresa-2')->sole();

    $this->get(route('companies.show', $company))
        ->assertRedirect(route('info.show'))
        ->assertSessionHas('current_company_id', $company->id);
});

test('a company can be created', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(1);
    $ciiu = CIIU::sole();

    $this->post(route('companies.store'), [
        'name' => 'Acme Industrial',
        'ruc' => '1790012345001',
        'ciiu' => ['code' => $ciiu->code],
        'email' => 'contacto@acme.com',
        'address' => 'Av. Amazonas',
        'ceo' => legalRepresentative(),
    ])
        ->assertRedirect(route('companies.index'))
        ->assertSessionHasNoErrors();

    $company = Company::where('ruc', '1790012345001')->sole();

    expect($company->name)->toBe('Acme Industrial')
        ->and($company->slug)->toBe('acme-industrial')
        ->and($company->email)->toBe('contacto@acme.com')
        ->and($company->ciiu_id)->toBe($ciiu->id)
        ->and($company->ceo)->toBe([
            'full_name' => 'María Fernanda Andrade',
            'id_card' => validIdCard(1),
            'position' => 'Gerente general',
            'email' => 'gerencia@acme.com',
            'phone' => '0991234567',
            'appointed_at' => '2024-03-01',
        ])
        ->and($company->metadata()->where('key', 'ceo')->count())->toBe(1);
});

test('a company slug is unique even when names produce the same slug', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(1);
    $ciiu = CIIU::sole();
    Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '1790012345001', 'ciiu_id' => $ciiu->id]);

    $this->post(route('companies.store'), [
        'name' => 'ACME!',
        'ruc' => '1790012345002',
        'ciiu' => ['code' => $ciiu->code],
        'email' => 'ventas@acme.com',
        'ceo' => legalRepresentative(),
    ])->assertSessionHasNoErrors();

    expect(Company::where('name', 'ACME!')->value('slug'))->toBe('acme-2');
});

test('a company requires valid data', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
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

test('a company can be updated and keeps its slug when the name does not change', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(1);
    $company = Company::sole();
    $company->update(['slug' => 'empresa-01']);
    $ciiu = CIIU::sole();

    $this->from(route('companies.index'))
        ->put(route('companies.update', $company), [
            'name' => 'Empresa 01',
            'ruc' => '1790012345001',
            'ciiu' => ['code' => $ciiu->code],
            'email' => 'nuevo@empresa.com',
            'address' => 'Av. Amazonas',
            'ceo' => legalRepresentative(),
        ])
        ->assertRedirect(route('companies.index'))
        ->assertSessionHasNoErrors();

    $company->refresh();

    expect($company->slug)->toBe('empresa-01')
        ->and($company->ruc)->toBe('1790012345001')
        ->and($company->email)->toBe('nuevo@empresa.com')
        ->and($company->address)->toBe('Av. Amazonas');
});

test('updating a company replaces its legal representative instead of adding another', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(1);
    $company = Company::sole();
    $payload = ['name' => $company->name, 'ruc' => $company->ruc, 'ciiu' => ['code' => 'A0111'], 'email' => 'uno@empresa.com'];

    $this->put(route('companies.update', $company), [...$payload, 'ceo' => legalRepresentative()])->assertSessionHasNoErrors();
    $this->put(route('companies.update', $company->fresh()), [...$payload, 'ceo' => legalRepresentative([
        'full_name' => 'Jorge Salazar',
        'id_card' => validIdCard(2),
        'email' => null,
        'phone' => null,
        'appointed_at' => null,
    ])])->assertSessionHasNoErrors();

    expect($company->metadata()->where('key', 'ceo')->count())->toBe(1)
        ->and($company->fresh()->ceo)->toMatchArray([
            'full_name' => 'Jorge Salazar',
            'id_card' => validIdCard(2),
            'email' => null,
            'phone' => null,
            'appointed_at' => null,
        ]);
});

test('the legal representative of the current company is updated from the info page', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(1);
    $company = Company::sole();

    $this->withSession(['current_company_id' => $company->id])
        ->put(route('info.update'), [
            'name' => 'Empresa 01',
            'ruc' => $company->ruc,
            'ciiu' => ['code' => 'A0111'],
            'email' => 'uno@empresa.com',
            'ceo' => legalRepresentative(),
        ])
        ->assertRedirect(route('info.show'))
        ->assertSessionHasNoErrors();

    expect($company->fresh()->ceo['full_name'])->toBe('María Fernanda Andrade');
});

test('a company requires a valid legal representative', function (array $ceo, array $errors) {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(1);

    $this->post(route('companies.store'), [
        'name' => 'Acme',
        'ruc' => '1790012345001',
        'ciiu' => ['code' => 'A0111'],
        'email' => 'contacto@acme.com',
        'ceo' => $ceo,
    ])->assertSessionHasErrors($errors);

    expect(Company::count())->toBe(1);
})->with([
    'missing' => [[], ['ceo.full_name', 'ceo.id_card', 'ceo.position']],
    'invalid id card' => [legalRepresentative(['id_card' => '1234567890']), ['ceo.id_card' => 'La cédula no es válida.']],
    'invalid email' => [legalRepresentative(['email' => 'no-es-correo']), ['ceo.email']],
    'future appointment' => [legalRepresentative(['appointed_at' => '2999-01-01']), ['ceo.appointed_at']],
]);

test('the company list and info page show the legal representative', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(2);
    $company = Company::where('slug', 'empresa-1')->sole();
    $company->metadata()->create(['key' => Company::CEO_KEY, 'value' => ['full_name' => 'Jorge Salazar', 'id_card' => validIdCard(2), 'position' => 'Gerente', 'email' => null, 'phone' => null, 'appointed_at' => null]]);

    $this->get(route('companies.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('companies.data.0.ceo.full_name', 'Jorge Salazar')
                ->where('companies.data.1.ceo', null)
            )
        );

    $this->withSession(['current_company_id' => $company->id])
        ->get(route('info.show'))
        ->assertInertia(fn (Assert $page) => $page->where('company.ceo.full_name', 'Jorge Salazar'));
});

test('a company can not take the email of another company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(2);
    Company::where('slug', 'empresa-1')->update(['email' => 'contacto@uno.com']);
    $company = Company::where('slug', 'empresa-2')->sole();

    $this->put(route('companies.update', $company), [
        'name' => 'Empresa 02',
        'ruc' => $company->ruc,
        'ciiu' => ['code' => 'A0111'],
        'email' => 'contacto@uno.com',
    ])->assertSessionHasErrors(['email' => 'Este correo electrónico ya está registrado en otra empresa.']);
});

test('a company without workers is deleted and stops being the current company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(2);
    $company = Company::where('slug', 'empresa-2')->sole();

    $this->withSession(['current_company_id' => $company->id])
        ->delete(route('companies.destroy', $company))
        ->assertRedirect(route('companies.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('current_company_id');

    $this->assertModelMissing($company);
});

test('a company with workers is not deleted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(2);
    $company = Company::where('slug', 'empresa-2')->sole();
    Employee::forceCreate([
        'first_name' => 'Ana',
        'last_name' => 'Pérez',
        'id_card' => '0102030405',
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
        'company_id' => $company->id,
    ]);

    $this->delete(route('companies.destroy', $company))
        ->assertSessionHasErrors(['company' => 'La empresa Empresa 02 tiene trabajadores o resultados SISAT registrados y no se puede eliminar.']);

    $this->assertModelExists($company);
});

test('the only company of the system is not deleted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanies(1);
    $company = Company::sole();

    $this->delete(route('companies.destroy', $company))
        ->assertSessionHasErrors(['company' => 'No se puede eliminar la única empresa del sistema.']);

    $this->assertModelExists($company);
});

test('a company where the user has no role can not be made current', function () {
    $user = User::factory()->create();
    createCompanies(2);
    assignCompanyRole($user, Company::where('slug', 'empresa-1')->sole(), 'medico');
    Role::findByName('medico', 'web')->givePermissionTo(Permission::findOrCreate('read.companies', 'web'));

    $this->actingAs($user)
        ->get(route('companies.show', Company::where('slug', 'empresa-2')->sole()))
        ->assertNotFound();
});
