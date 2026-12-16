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
    ])
        ->assertRedirect(route('companies.index'))
        ->assertSessionHasNoErrors();

    $company = Company::where('ruc', '1790012345001')->sole();

    expect($company->name)->toBe('Acme Industrial')
        ->and($company->slug)->toBe('acme-industrial')
        ->and($company->email)->toBe('contacto@acme.com')
        ->and($company->ciiu_id)->toBe($ciiu->id);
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
        ])
        ->assertRedirect(route('companies.index'))
        ->assertSessionHasNoErrors();

    $company->refresh();

    expect($company->slug)->toBe('empresa-01')
        ->and($company->ruc)->toBe('1790012345001')
        ->and($company->email)->toBe('nuevo@empresa.com')
        ->and($company->address)->toBe('Av. Amazonas');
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
