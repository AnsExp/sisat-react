<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\Position;
use App\Models\User;
use App\Models\VulnerabilityGroup;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A company with two workspaces, three positions, two vulnerability groups
 * and five employees, measured on 2026-06-15:
 *
 * | name   | workspace      | position   | gender | age | vulnerability            |
 * |--------|----------------|------------|--------|-----|--------------------------|
 * | Ana    | Producción     | Operario   | female | 23  | Embarazo                 |
 * | Bruno  | Producción     | Operario   | male   | 30  | Discapacidad (expired)   |
 * | Carla  | Producción     | Supervisor | female | 41  | Discapacidad             |
 * | Diego  | Administración | Contador   | male   | 58  |                          |
 * | Elena  | (none)         | (none)     | (null) | 30  |                          |
 *
 * @return array{company: Company, production: Workspace, administration: Workspace, operator: Position, pregnancy: VulnerabilityGroup, disability: VulnerabilityGroup}
 */
function createDashboardScenario(): array
{
    test()->travelTo('2026-06-15');

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);

    $production = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $administration = Workspace::forceCreate(['name' => 'Administración', 'company_id' => $company->id]);
    $operator = Position::forceCreate(['name' => 'Operario', 'workspace_id' => $production->id]);
    $supervisor = Position::forceCreate(['name' => 'Supervisor', 'workspace_id' => $production->id]);
    $accountant = Position::forceCreate(['name' => 'Contador', 'workspace_id' => $administration->id]);

    $pregnancy = VulnerabilityGroup::forceCreate(['slug' => 'embarazo', 'name' => 'Embarazo']);
    $disability = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);

    $employee = fn (string $name, ?Workspace $workspace, ?Position $position, ?string $gender, string $birthday): Employee => Employee::forceCreate([
        'first_name' => $name,
        'last_name' => 'Pérez',
        'id_card' => fake()->unique()->numerify('##########'),
        'birthday' => $birthday,
        'hired_at' => '2020-01-01',
        'gender' => $gender,
        'company_id' => $company->id,
        'workspace_id' => $workspace?->id,
        'position_id' => $position?->id,
    ]);

    $ana = $employee('Ana', $production, $operator, 'female', '2003-01-10');
    $bruno = $employee('Bruno', $production, $operator, 'male', '1996-01-10');
    $carla = $employee('Carla', $production, $supervisor, 'female', '1985-01-10');
    $employee('Diego', $administration, $accountant, 'male', '1968-01-10');
    $employee('Elena', null, null, null, '1996-03-01');

    EmployeeVulnerability::forceCreate(['employee_id' => $ana->id, 'vulnerability_group_id' => $pregnancy->id, 'valid_from' => '2026-01-01']);
    EmployeeVulnerability::forceCreate(['employee_id' => $bruno->id, 'vulnerability_group_id' => $disability->id, 'valid_from' => '2025-01-01', 'valid_to' => '2026-01-01']);
    EmployeeVulnerability::forceCreate(['employee_id' => $carla->id, 'vulnerability_group_id' => $disability->id, 'valid_from' => '2024-01-01', 'valid_to' => '2027-01-01']);

    return compact('company', 'production', 'administration', 'operator', 'pregnancy', 'disability');
}

/**
 * Loads the deferred dashboard stats for the given query.
 *
 * @param  array<string, mixed>  $query
 * @return array<string, mixed>
 */
function dashboardStats(Company $company, array $query = []): array
{
    $stats = [];

    test()->get(route('employees.dashboard', [$company, ...$query]))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$stats) {
            $page->component('employees/dashboard')
                ->missing('stats')
                ->loadDeferredProps(function (Assert $reload) use (&$stats) {
                    $stats = $reload->toArray()['props']['stats'];
                });
        });

    return $stats;
}

/**
 * The breakdown as label => employees.
 *
 * @param  list<array{label: string, employees: int}>  $rows
 * @return array<string, int>
 */
function breakdown(array $rows): array
{
    return collect($rows)->pluck('employees', 'label')->all();
}

test('guests are redirected to the login page', function () {
    ['company' => $company] = createDashboardScenario();

    $this->get(route('employees.dashboard', $company))->assertRedirect(route('login'));
});

test('the dashboard summarizes all the employees of the company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    ['company' => $company] = createDashboardScenario();

    $stats = dashboardStats($company);

    expect($stats['summary'])->toBe([
        'companyEmployees' => 5,
        'employees' => 5,
        'averageAge' => 36.4,
        'women' => 2,
        'men' => 2,
        'vulnerable' => 2,
        'withoutWorkspace' => 1,
    ])
        ->and(breakdown($stats['byWorkspace']))->toBe(['Producción' => 3, 'Administración' => 1, 'Sin área' => 1])
        ->and(breakdown($stats['byPosition']))->toBe(['Operario' => 2, 'Supervisor' => 1, 'Contador' => 1])
        ->and(breakdown($stats['byGender']))->toBe(['Masculino' => 2, 'Femenino' => 2, 'Otro' => 0, 'No especificado' => 1])
        ->and(breakdown($stats['byAgeGroup']))->toBe(['Menos de 25' => 1, '25 a 34' => 2, '35 a 44' => 1, '45 a 54' => 0, '55 a 64' => 1, '65 o más' => 0])
        ->and(breakdown($stats['byVulnerability']))->toBe(['Discapacidad' => 1, 'Embarazo' => 1]);
});

test('the filters define the group of people and each chart ignores its own filter', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    ['company' => $company, 'production' => $production] = createDashboardScenario();

    $stats = dashboardStats($company, ['workspace_id' => $production->id, 'gender' => 'female']);

    expect($stats['summary']['employees'])->toBe(2)
        ->and($stats['summary']['averageAge'])->toEqual(32)
        ->and(breakdown($stats['byWorkspace']))->toBe(['Producción' => 2, 'Administración' => 0])
        ->and(breakdown($stats['byGender']))->toBe(['Masculino' => 1, 'Femenino' => 2, 'Otro' => 0])
        ->and(breakdown($stats['byPosition']))->toBe(['Operario' => 1, 'Supervisor' => 1]);
});

test('employees can be segmented by age range and vulnerability group', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    ['company' => $company, 'disability' => $disability] = createDashboardScenario();

    expect(dashboardStats($company, ['min_age' => 25, 'max_age' => 34])['summary']['employees'])->toBe(2);

    $stats = dashboardStats($company, ['vulnerability_group_id' => $disability->id]);

    expect($stats['summary']['employees'])->toBe(1)
        ->and(breakdown($stats['byVulnerability']))->toBe(['Discapacidad' => 1, 'Embarazo' => 1]);
});

test('the filter options and the applied filters are sent with the page', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    ['company' => $company, 'operator' => $operator] = createDashboardScenario();

    $this->get(route('employees.dashboard', [$company, 'position_id' => $operator->id, 'vulnerability_group_id' => 'abc']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.position_id', $operator->id)
            ->where('filters.vulnerability_group_id', null)
            ->has('workspaces', 2)
            ->has('vulnerabilityGroups', 2)
        );
});
