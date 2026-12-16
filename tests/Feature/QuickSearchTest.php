<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);

    $module = SisatModule::forceCreate(['name' => 'Accidentes de trabajo', 'slug' => 'workplace-accidents']);
    SisatActivity::forceCreate(['name' => 'Investigación de accidentes', 'slug' => 'accident-investigation-procedure', 'sisat_module_id' => $module->id, 'responsable' => WorkStaff::SECURITY_MONITOR, 'rules' => []]);
    SisatActivity::forceCreate(['name' => 'Investigación sin página', 'slug' => 'no-page', 'sisat_module_id' => $module->id, 'responsable' => WorkStaff::SECURITY_MONITOR, 'rules' => []]);
});

function quickSearchEmployee(Company $company, string $firstName, string $idCard, ?string $firedAt = null): Employee
{
    return Employee::forceCreate([
        'first_name' => $firstName,
        'last_name' => 'Pérez',
        'id_card' => $idCard,
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
        'fired_at' => $firedAt,
        'company_id' => $company->id,
    ]);
}

test('employees of the current company are found by name or id card, working ones first', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $ana = quickSearchEmployee($this->company, 'Ana', '1710034065');
    quickSearchEmployee($this->company, 'Andrés', '0926687856', firedAt: '2026-01-01');
    quickSearchEmployee($this->company, 'Luis', '1700000001');
    quickSearchEmployee($this->otherCompany, 'Anabel', '3050000003');

    $this->getJson(route('quick-search', ['q' => 'an']))
        ->assertOk()
        ->assertJsonPath('employees.*.full_name', ['Ana Pérez', 'Andrés Pérez'])
        ->assertJsonPath('employees.0.fired', false)
        ->assertJsonPath('employees.0.url', route('employees.show', $ana, absolute: false))
        ->assertJsonPath('employees.1.fired', true);

    $this->getJson(route('quick-search', ['q' => '17100']))
        ->assertJsonPath('employees.*.full_name', ['Ana Pérez']);
});

test('sisat activities with a page are found by name or module, ignoring accents and case', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->getJson(route('quick-search', ['q' => 'INVESTIGACION']))
        ->assertOk()
        ->assertJsonPath('activities', [[
            'name' => 'Investigación de accidentes',
            'module' => 'Accidentes de trabajo',
            'url' => '/sisat/workplace-accidents/accident-investigation-procedure',
        ]]);

    $this->getJson(route('quick-search', ['q' => 'trabajo investig']))
        ->assertJsonCount(1, 'activities');
});

test('an empty term finds nothing', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    quickSearchEmployee($this->company, 'Ana', '1710034065');

    $this->getJson(route('quick-search', ['q' => '  ']))
        ->assertOk()
        ->assertExactJson(['employees' => [], 'activities' => []]);
});

test('each kind of result needs its permission', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, 'recepcion');
    Role::findByName('recepcion', 'web')->givePermissionTo(Permission::findOrCreate('read.employees', 'web'));
    quickSearchEmployee($this->company, 'Ana', '1710034065');

    $this->actingAs($user)
        ->getJson(route('quick-search', ['q' => 'a']))
        ->assertOk()
        ->assertJsonCount(1, 'employees')
        ->assertJsonCount(0, 'activities');
});

test('users who cannot read employees nor sisat cannot search', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, 'recepcion');
    Permission::findOrCreate('read.employees', 'web');
    Permission::findOrCreate('read.sisat', 'web');

    $this->actingAs($user)->getJson(route('quick-search', ['q' => 'a']))->assertForbidden();
});

test('guests cannot search', function () {
    $this->getJson(route('quick-search', ['q' => 'a']))->assertUnauthorized();
});
