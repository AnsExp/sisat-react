<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Http\Services\FemoService;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use App\Models\VulnerabilityGroup;
use App\Models\Workspace;
use App\Modules\ActivityCalculator;
use App\Modules\ModuleChecker;
use Database\Seeders\RoleSeeder;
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

test('the dashboard sends the overview of the current company', function () {
    ActivityCalculator::flush();
    ModuleChecker::flush();
    $this->travelTo('2026-12-14 10:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $company = createDashboardCompany('Alfa', $ciiu);
    $other = createDashboardCompany('Zeta', $ciiu);
    $production = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    Workspace::forceCreate(['name' => 'Bodega', 'company_id' => $company->id]);

    $this->travelTo('2026-11-20 10:00');
    $ana = createDashboardEmployee($company, 'Ana', $production);
    $this->travelTo('2026-12-02 10:00');
    $luis = createDashboardEmployee($company, 'Luis', $production);
    $this->travelTo('2026-12-14 10:00');
    $zoila = createDashboardEmployee($other, 'Zoila');

    $ana->absence()->create(['starts_on' => '2026-12-13', 'ends_on' => '2026-12-15', 'cause' => 'common_illness']);
    $luis->absence()->create(['starts_on' => '2026-03-02', 'ends_on' => '2026-03-03', 'cause' => 'personal_leave']);
    $zoila->absence()->create(['starts_on' => '2026-12-14', 'ends_on' => '2026-12-14', 'cause' => 'common_illness']);

    $pregnancy = VulnerabilityGroup::forceCreate(['slug' => 'embarazo', 'name' => 'Embarazo']);
    $disability = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);
    EmployeeVulnerability::forceCreate(['employee_id' => $ana->id, 'vulnerability_group_id' => $pregnancy->id, 'valid_from' => '2026-04-01', 'valid_to' => '2026-12-31']);
    EmployeeVulnerability::forceCreate(['employee_id' => $luis->id, 'vulnerability_group_id' => $disability->id, 'valid_from' => '2025-01-01', 'valid_to' => null]);
    EmployeeVulnerability::forceCreate(['employee_id' => $luis->id, 'vulnerability_group_id' => $pregnancy->id, 'valid_from' => '2025-01-01', 'valid_to' => '2025-06-30']);

    $module = SisatModule::forceCreate(['name' => 'Accidentes de trabajo', 'slug' => 'workplace-accidents']);
    $accidents = SisatActivity::forceCreate([
        'name' => 'Investigación de accidentes',
        'slug' => 'accident-investigation-procedure',
        'sisat_module_id' => $module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
    foreach ([['accident_with_leave', '2026-12-01', $company], ['incident', '2026-12-05', $company], ['incident', '2026-02-10', $company], ['incident', '2025-11-30', $company], ['accident_with_leave', '2026-12-01', $other]] as [$type, $date, $owner]) {
        SisatResult::forceCreate(['company_id' => $owner->id, 'sisat_activity_id' => $accidents->id, 'data' => ['work_incident' => $type, 'date' => $date, 'status' => 'registered']]);
    }
    // Registered by mistake: closed as erroneous, it does not count.
    SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $accidents->id, 'data' => ['work_incident' => 'accident_with_leave', 'date' => '2026-12-02', 'status' => 'registered', 'closure' => ['reason' => 'erroneous', 'date' => '2026-12-03', 'details' => 'Duplicado']]]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('selectedCompanyId', $company->id)
            ->missing('stats')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('stats.employees', ['total' => 2, 'new_this_month' => 1])
                ->where('stats.modules.0.slug', 'workplace-accidents')
                ->where('stats.sisat.activities', 1)
                ->where('stats.absences.year', 2026)
                ->where('stats.absences.lost_days', 4)
                ->where('stats.accidents.year', ['accident_with_leave' => 1, 'accident_without_leave' => 0, 'incident' => 2])
                ->has('stats.accidents.months', 12)
                ->where('stats.accidents.months.0', ['from' => '2026-01-01', 'to' => '2026-01-31', 'counts' => ['accident_with_leave' => 0, 'accident_without_leave' => 0, 'incident' => 0]])
                ->where('stats.accidents.months.11', ['from' => '2026-12-01', 'to' => '2026-12-14', 'counts' => ['accident_with_leave' => 1, 'accident_without_leave' => 0, 'incident' => 1]])
                ->where('stats.vulnerability_groups', [
                    ['slug' => 'discapacidad', 'name' => 'Discapacidad', 'employees' => 1],
                    ['slug' => 'embarazo', 'name' => 'Embarazo', 'employees' => 1],
                ])
                ->where('stats.workspaces', [['name' => 'Producción', 'employees' => 2], ['name' => 'Bodega', 'employees' => 0]])
                ->where('stats.attention.absent_today_total', 1)
                ->where('stats.attention.absent_today.0', ['key' => $ana->key, 'full_name' => 'Ana Pérez', 'cause' => 'Enfermedad común', 'ends_on' => '2026-12-15'])
                ->missing('stats.attention.expiring_vulnerabilities')
                ->where('stats.pending.totals', ['iess_notice' => 1, 'femo' => 2, 'vulnerability' => 1, 'ppe' => 0])
                ->where('stats.pending.items.3', [
                    'kind' => 'vulnerability',
                    'key' => 'vulnerability-'.EmployeeVulnerability::where('employee_id', $ana->id)->value('id'),
                    'title' => 'Ana Pérez',
                    'detail' => 'Embarazo · revisar si sigue vigente',
                    'due' => '2026-12-31',
                    'date' => null,
                    'employee_key' => $ana->key,
                    'module_slug' => null,
                    'activity_slug' => null,
                ])
            )
        );
});

/**
 * Creates an employee of the company.
 */
function createDashboardEmployee(Company $company, string $firstName, ?Workspace $workspace = null): Employee
{
    return Employee::forceCreate([
        'key' => Employee::generateKey(),
        'first_name' => $firstName,
        'last_name' => 'Pérez',
        'id_card' => fake()->unique()->numerify('##########'),
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
        'company_id' => $company->id,
        'workspace_id' => $workspace?->id,
    ]);
}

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

test('the dashboard shows the first company by name by default', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    createDashboardCompany('Beta', $ciiu);
    $firstCompany = createDashboardCompany('Alfa', $ciiu);

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('allowedCompanies', 2)
            ->where('selectedCompanyId', $firstCompany->id)
        );
});

test('the dashboard shows the company chosen in the session', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    createDashboardCompany('Alfa', $ciiu);
    $secondCompany = createDashboardCompany('Beta', $ciiu);

    $this->withSession(['current_company_id' => $secondCompany->id])
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCompanyId', $secondCompany->id)
        );
});

test('the dashboard falls back to the first company when the one in the session does not exist', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createDashboardCompany('Alfa', CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]));

    $this->withSession(['current_company_id' => 999])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCompanyId', $company->id)
        );
});

/**
 * Attaches to the employee a FEMO document uploaded on the given date.
 */
function dashboardFemoAt(Employee $employee, string $date, string $key = FemoService::EVALUATION_KEY): void
{
    $employee->documents()->forceCreate([
        'company_id' => $employee->company_id,
        'key' => $key,
        'filename' => 'femo.pdf',
        'filepath' => "{$employee->id}-{$date}.pdf",
        'created_at' => $date,
    ]);
}

test('the dashboard counts the employees with the femo pending, expired, expiring in two months and up to date', function () {
    $this->travelTo('2026-12-16 12:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $company = createDashboardCompany('Alfa', $ciiu);

    createDashboardEmployee($company, 'Ana');
    dashboardFemoAt(createDashboardEmployee($company, 'Bruno'), '2025-12-01');
    dashboardFemoAt(createDashboardEmployee($company, 'Fabio'), '2026-06-01', FemoService::CERTIFICATE_KEY);
    dashboardFemoAt(createDashboardEmployee($company, 'Carla'), '2026-01-10');
    dashboardFemoAt(createDashboardEmployee($company, 'Diego'), '2026-02-16 12:00');
    dashboardFemoAt(createDashboardEmployee($company, 'Elena'), '2026-06-01');
    dashboardFemoAt(createDashboardEmployee(createDashboardCompany('Zeta', $ciiu), 'Zoila'), '2026-06-01');

    $this->withSession(['current_company_id' => $company->id])
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('stats.femo', ['pending' => 2, 'expired' => 1, 'expiring' => 2, 'up_to_date' => 1, 'expiring_months' => 2])
        ));
});

test('the dashboard leaves out dismissed employees', function () {
    $this->travelTo('2026-12-16 12:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $company = createDashboardCompany('Alfa', $ciiu);
    createDashboardEmployee($company, 'Ana');
    createDashboardEmployee($company, 'Luis')->update(['fired_at' => '2026-12-01']);

    $this->withSession(['current_company_id' => $company->id])
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('stats.employees.total', 1)
            ->where('stats.femo.pending', 1)
        ));
});

test('the dashboard lists the pending items with a deadline, the most overdue first', function () {
    $this->travelTo('2026-12-16 12:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $company = createDashboardCompany('Alfa', $ciiu);

    $ana = createDashboardEmployee($company, 'Ana');
    $bruno = createDashboardEmployee($company, 'Bruno');
    dashboardFemoAt($bruno, '2025-12-01 09:00');
    $carla = createDashboardEmployee($company, 'Carla');
    dashboardFemoAt($carla, '2026-01-20 09:00');
    dashboardFemoAt(createDashboardEmployee($company, 'Diego'), '2026-06-01 09:00');
    $fired = createDashboardEmployee($company, 'Elena');
    $fired->forceFill(['fired_at' => '2026-11-01'])->save();

    $module = SisatModule::forceCreate(['name' => 'Accidentes de trabajo', 'slug' => 'workplace-accidents']);
    $accidents = SisatActivity::forceCreate([
        'name' => 'Investigación de accidentes',
        'slug' => 'accident-investigation-procedure',
        'sisat_module_id' => $module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
    $pending = SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $accidents->id, 'data' => ['work_incident' => 'accident_without_leave', 'date' => '2026-12-10', 'employee' => ['id' => $ana->id], 'status' => 'registered']]);
    SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $accidents->id, 'data' => ['work_incident' => 'accident_with_leave', 'date' => '2026-12-01', 'employee' => ['id' => $bruno->id], 'status' => 'social_security', 'stages' => ['social_security' => ['date' => '2026-12-05']]]]);
    SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $accidents->id, 'data' => ['work_incident' => 'incident', 'date' => '2026-12-11', 'status' => 'registered']]);

    $group = VulnerabilityGroup::forceCreate(['slug' => 'embarazo', 'name' => 'Embarazo']);
    EmployeeVulnerability::forceCreate(['employee_id' => $carla->id, 'vulnerability_group_id' => $group->id, 'valid_from' => '2026-04-01', 'valid_to' => '2026-12-20']);
    EmployeeVulnerability::forceCreate(['employee_id' => $carla->id, 'vulnerability_group_id' => $group->id, 'valid_from' => '2026-04-01', 'valid_to' => '2027-03-01']);

    $this->withSession(['current_company_id' => $company->id])
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('stats.pending.totals', ['iess_notice' => 1, 'femo' => 3, 'vulnerability' => 1, 'ppe' => 0])
            ->where('stats.pending.femo_months', 2)
            ->where('stats.pending.vulnerability_days', 30)
            ->where('stats.pending.items', fn ($items) => collect($items)->map(fn ($item) => [$item['kind'], $item['title'], $item['due'], $item['date']])->all() === [
                ['femo', 'Ana Pérez', '2020-01-01', null],
                ['femo', 'Bruno Pérez', '2026-12-01', '2025-12-01'],
                ['vulnerability', 'Carla Pérez', '2026-12-20', null],
                ['iess_notice', 'Aviso de accidente al IESS', '2026-12-24', '2026-12-10'],
                ['femo', 'Carla Pérez', '2027-01-20', '2026-01-20'],
            ])
            ->where('stats.pending.items.3', [
                'kind' => 'iess_notice',
                'key' => "iess-{$pending->id}",
                'title' => 'Aviso de accidente al IESS',
                'detail' => 'Ana Pérez · Accidente sin baja',
                'due' => '2026-12-24',
                'date' => '2026-12-10',
                'employee_key' => null,
                'module_slug' => 'workplace-accidents',
                'activity_slug' => 'accident-investigation-procedure',
            ])
        ));
});

test('the dashboard counts the cases still open, of any date, by type', function () {
    $this->travelTo('2026-12-16 12:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $company = createDashboardCompany('Alfa', $ciiu);
    $module = SisatModule::forceCreate(['name' => 'Accidentes de trabajo', 'slug' => 'workplace-accidents']);
    $accidents = SisatActivity::forceCreate([
        'name' => 'Investigación de accidentes',
        'slug' => 'accident-investigation-procedure',
        'sisat_module_id' => $module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
    $case = fn (string $type, string $status, array $extra = []) => SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $accidents->id, 'data' => ['work_incident' => $type, 'date' => '2025-06-02', 'status' => $status, ...$extra]]);

    $case('accident_with_leave', 'registered');
    $case('accident_without_leave', 'investigated');
    $case('accident_with_leave', 'closed_actions');
    $case('accident_with_leave', 'social_security', ['closure' => ['reason' => 'iess_qualified', 'date' => '2025-07-01', 'details' => 'Calificado']]);
    $case('accident_with_leave', 'registered', ['closure' => ['reason' => 'erroneous', 'date' => '2025-06-03', 'details' => 'Duplicado']]);
    $case('incident', 'registered');

    $this->withSession(['current_company_id' => $company->id])
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('stats.accidents.open', ['accident_with_leave' => 1, 'accident_without_leave' => 1, 'incident' => 1])
        ));
});

test('the dashboard hides the vulnerability groups from the monitor', function (string $role, bool $sees) {
    $this->travelTo('2026-12-16 12:00');
    $this->seed(RoleSeeder::class);
    $company = createRoleCompany('Alfa');
    $user = User::factory()->create();
    assignCompanyRole($user, $company, $role);
    $employee = createDashboardEmployee($company, 'Carla');
    $group = VulnerabilityGroup::forceCreate(['slug' => 'embarazo', 'name' => 'Embarazo']);
    EmployeeVulnerability::forceCreate(['employee_id' => $employee->id, 'vulnerability_group_id' => $group->id, 'valid_from' => '2026-04-01', 'valid_to' => '2026-12-20']);

    $this->actingAs($user)
        ->withSession(['current_company_id' => $company->id])
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('stats.vulnerability_groups', fn ($groups) => $sees ? count($groups) === 1 : $groups === null)
            ->where('stats.pending.totals', fn ($totals) => collect($totals)->has('vulnerability') === $sees)
            ->where('stats.pending.items', fn ($items) => collect($items)->contains('kind', 'vulnerability') === $sees)
        ));
})->with([
    'medical' => ['medical', true],
    'monitor' => ['monitor', false],
    'manager' => ['manager', true],
]);
