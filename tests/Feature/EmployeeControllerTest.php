<?php

use App\Enums\RiskLevel;
use App\Enums\WorkAptitude;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Services\FemoService;
use App\Models\CIIU;
use App\Models\Ciuo;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\Position;
use App\Models\User;
use App\Models\VulnerabilityGroup;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Creates a company with the given employee first names.
 *
 * @param  list<string>  $firstNames
 */
function createCompanyWithEmployees(string $slug, array $firstNames): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    $company = Company::forceCreate([
        'name' => "Empresa {$slug}",
        'slug' => $slug,
        'ruc' => str_pad((string) crc32($slug), 13, '0', STR_PAD_LEFT),
        'ciiu_id' => $ciiu->id,
    ]);

    foreach ($firstNames as $index => $firstName) {
        Employee::forceCreate([
            'first_name' => $firstName,
            'last_name' => 'Pérez',
            'id_card' => validIdCard($company->id * 1000 + $index),
            'birthday' => '1990-01-01',
            'hired_at' => '2020-01-01',
            'company_id' => $company->id,
        ]);
    }

    return $company;
}

test('guests are redirected to the login page', function () {
    $company = createCompanyWithEmployees('acme', []);

    $this->get(route('employees.index', $company))->assertRedirect(route('login'));
});

test('employees of the company are listed in order and paginated', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    config(['app.page_limit' => 2]);
    $company = createCompanyWithEmployees('acme', ['Carlos', 'Ana', 'Beatriz']);
    createCompanyWithEmployees('otra', ['Andrés']);

    $this->get(route('employees.index', $company))
        ->assertInertia(fn (Assert $page) => $page
            ->component('employees/index')
            ->where('company.slug', 'acme')
            ->missing('data')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('data.data', 2)
                ->where('data.data.0.full_name', 'Ana Pérez')
                ->where('data.data.1.full_name', 'Beatriz Pérez')
                ->where('data.meta.total', 3)
                ->where('data.meta.last_page', 2)
            )
        );

    $this->get(route('employees.index', [$company, 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('data.data', 1)
                ->where('data.data.0.full_name', 'Carlos Pérez')
            )
        );
});

/**
 * Creates a workspace of the company with the given position names.
 *
 * @param  list<string>  $positionNames
 */
function createWorkspace(Company $company, string $name, array $positionNames = []): Workspace
{
    $workspace = Workspace::forceCreate(['name' => $name, 'company_id' => $company->id]);

    foreach ($positionNames as $positionName) {
        Position::forceCreate(['name' => $positionName, 'workspace_id' => $workspace->id]);
    }

    return $workspace;
}

test('workspaces come with their positions and positions are loaded only on partial reloads', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $production = createWorkspace($company, 'Producción', ['Operario', 'Supervisor']);
    createWorkspace($company, 'Administración', ['Contador']);
    $otherWorkspace = createWorkspace(createCompanyWithEmployees('otra', []), 'Bodega', ['Bodeguero']);

    $this->get(route('employees.index', $company))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('positions')
            ->has('workspaces', 2)
            ->where('workspaces.0.name', 'Administración')
            ->has('workspaces.0.positions', 1)
            ->where('workspaces.1.name', 'Producción')
            ->where('workspaces.1.positions.0.name', 'Operario')
            ->where('workspaces.1.positions.1.name', 'Supervisor')
        );

    $this->get(route('employees.index', [$company, 'workspace' => $production->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('positions', fn (Assert $reload) => $reload
                ->has('positions', 2)
                ->where('positions.0.name', 'Operario')
                ->where('positions.1.name', 'Supervisor')
            )
        );

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
        'X-Inertia-Partial-Component' => 'employees/index',
        'X-Inertia-Partial-Data' => 'positions',
    ])->get(route('employees.index', [$company, 'workspace' => $otherWorkspace->id]))->assertNotFound();
});

test('an employee is shown with the workspace and position', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Ana']);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);
    $employee = Employee::sole();
    $employee->update(['workspace_id' => $workspace->id, 'position_id' => $workspace->positions()->sole()->id]);

    $this->get(route('employees.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('employees/show')
            ->where('currentCompany.slug', 'acme')
            ->where('employee.id', $employee->id)
            ->where('employee.full_name', 'Ana Pérez')
            ->where('employee.workspace.name', 'Producción')
            ->where('employee.position.name', 'Operario')
            ->has('employee.documents', 0)
        );
});

test('an employee is shown with their absences of this year and the latest ones', function () {
    $this->travelTo('2026-12-16');
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanyWithEmployees('acme', ['Ana', 'Luis']);
    [$ana, $luis] = Employee::orderBy('id')->get()->all();
    $ana->absence()->create(['starts_on' => '2025-12-30', 'ends_on' => '2026-01-02', 'cause' => 'common_illness']);
    foreach (range(1, 5) as $month) {
        $ana->absence()->create(['starts_on' => "2026-0{$month}-10", 'ends_on' => "2026-0{$month}-11", 'cause' => 'personal_leave']);
    }
    $luis->absence()->create(['starts_on' => '2026-07-01', 'ends_on' => '2026-07-01', 'cause' => 'common_illness']);

    $this->get(route('employees.show', $ana))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('absences.summary', ['year' => 2026, 'absences' => 6, 'days' => 12, 'medical_days' => 2])
            ->has('absences.latest', 5)
            ->where('absences.latest.0.starts_on', '2026-05-10')
            ->where('absences.latest.4.starts_on', '2026-01-10')
        );
});

test('an employee is shown without absences to a user who cannot read them', function () {
    $user = User::factory()->create();
    $company = createCompanyWithEmployees('acme', ['Ana']);
    assignCompanyRole($user, $company, 'recepcion');
    Role::findByName('recepcion', 'web')->givePermissionTo(Permission::findOrCreate('read.employees', 'web'));

    $this->actingAs($user)
        ->get(route('employees.show', Employee::sole()))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('absences', null));
});

test('an employee is not shown through another company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanyWithEmployees('acme', ['Ana']);
    $otherCompany = createCompanyWithEmployees('otra', []);

    $this->withSession(['current_company_id' => $otherCompany->id])
        ->get(route('employees.show', Employee::sole()))
        ->assertNotFound();
});

test('positions are empty when no workspace is given', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    createWorkspace($company, 'Producción', ['Operario']);

    $this->get(route('employees.index', [$company, 'workspace' => '']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('positions', fn (Assert $reload) => $reload
                ->where('positions', [])
            )
        );
});

test('an employee can be created for a company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);
    $position = $workspace->positions()->sole();

    $this->post(route('employees.store'), [
        'first_name' => 'Ana',
        'second_first_name' => 'María',
        'last_name' => 'Pérez',
        'id_card' => '1710034065',
        'birthday' => '1990-05-20',
        'hired_at' => '2020-01-01',
        'email' => 'ana@acme.com',
        'phone' => '0991234567',
        'gender' => 'female',
        'workspace' => ['id' => $workspace->id],
        'position' => ['id' => $position->id],
    ])
        ->assertRedirect(route('employees.index'))
        ->assertSessionHasNoErrors();

    $employee = Employee::sole();

    expect($employee->company_id)->toBe($company->id)
        ->and($employee->first_name)->toBe('Ana')
        ->and($employee->id_card)->toBe('1710034065')
        ->and($employee->birthday->toDateString())->toBe('1990-05-20')
        ->and($employee->gender->value)->toBe('female')
        ->and($employee->workspace_id)->toBe($workspace->id)
        ->and($employee->position_id)->toBe($position->id);
});

test('an employee requires valid data', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Carlos']);
    $existingIdCard = Employee::sole()->id_card;

    $this->post(route('employees.store'), [
        'first_name' => '',
        'last_name' => '',
        'id_card' => $existingIdCard,
        'birthday' => 'no-es-una-fecha',
        'hired_at' => '2020-01-01',
        'email' => 'no-es-un-correo',
        'gender' => 'desconocido',
    ])->assertSessionHasErrors(['first_name', 'last_name', 'id_card', 'birthday', 'email', 'gender', 'workspace.id', 'position.id']);

    expect(Employee::count())->toBe(1);
});

test('the position must belong to the selected workspace of the company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $production = createWorkspace($company, 'Producción', ['Operario']);
    $administration = createWorkspace($company, 'Administración', ['Contador']);
    $otherWorkspace = createWorkspace(createCompanyWithEmployees('otra', []), 'Bodega', ['Bodeguero']);

    $employee = [
        'first_name' => 'Ana',
        'last_name' => 'Pérez',
        'id_card' => '1710034065',
        'birthday' => '1990-05-20',
        'hired_at' => '2020-01-01',
    ];

    $this->post(route('employees.store'), [
        ...$employee,
        'workspace' => ['id' => $production->id],
        'position' => ['id' => $administration->positions()->sole()->id],
    ])->assertSessionHasErrors('position.id');

    $this->post(route('employees.store'), [
        ...$employee,
        'workspace' => ['id' => $otherWorkspace->id],
        'position' => ['id' => $otherWorkspace->positions()->sole()->id],
    ])->assertSessionHasErrors('workspace.id');

    expect(Employee::count())->toBe(0);
});

test('an id card cannot be repeated even in another company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanyWithEmployees('acme', ['Carlos']);
    $otherCompany = createCompanyWithEmployees('otra', []);
    $workspace = createWorkspace($otherCompany, 'Producción', ['Operario']);

    $this->withSession(['current_company_id' => $otherCompany->id])->post(route('employees.store'), [
        'first_name' => 'Carlos',
        'last_name' => 'Pérez',
        'id_card' => Employee::sole()->id_card,
        'birthday' => '1985-01-01',
        'hired_at' => '2020-01-01',
        'workspace' => ['id' => $workspace->id],
        'position' => ['id' => $workspace->positions()->sole()->id],
    ])->assertSessionHasErrors('id_card');

    expect($otherCompany->employees()->count())->toBe(0);
});

test('employees can be imported from a csv file', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);

    $csv = "\u{FEFF}primer_nombre;segundo_nombre;primer_apellido;segundo_apellido;cedula;fecha_nacimiento;fecha_ingreso;telefono;email;genero\n"
        ."Ana;María;Pérez;Gómez;1712345678;1990-05-20;2018-03-01;0991234567;ana@acme.com;femenino\n"
        ."Carlos;;Torres;;0923456789;15/08/1985;02/01/2024;;;M\n"
        ."\n";

    $this->post(route('employees.import', $company), [
        'file' => UploadedFile::fake()->createWithContent('empleados.csv', $csv),
    ])
        ->assertRedirect(route('employees.index'))
        ->assertSessionHasNoErrors();

    $employees = $company->employees()->orderBy('first_name')->get();

    expect($employees)->toHaveCount(2)
        ->and($employees[0]->second_first_name)->toBe('María')
        ->and($employees[0]->gender->value)->toBe('female')
        ->and($employees[1]->second_first_name)->toBeNull()
        ->and($employees[1]->birthday->toDateString())->toBe('1985-08-15')
        ->and($employees[0]->hired_at->toDateString())->toBe('2018-03-01')
        ->and($employees[1]->hired_at->toDateString())->toBe('2024-01-02')
        ->and($employees[1]->gender->value)->toBe('male');
});

test('no employee is imported when a row is invalid', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Carlos']);
    $existingIdCard = Employee::sole()->id_card;

    $csv = "primer_nombre,primer_apellido,cedula,fecha_nacimiento,fecha_ingreso\n"
        ."Ana,Pérez,1712345678,1990-05-20,2018-03-01\n"
        .",Torres,{$existingIdCard},1985-08-15,2018-03-01\n"
        ."Luis,Mora,1712345678,1980-01-01,\n";

    $this->post(route('employees.import', $company), [
        'file' => UploadedFile::fake()->createWithContent('empleados.csv', $csv),
    ])->assertSessionHasErrors(['rows.3', 'rows.4'])
        ->assertSessionDoesntHaveErrors(['rows.2']);

    expect(Employee::count())->toBe(1);
});

test('the csv file must have the required columns', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);

    $this->post(route('employees.import', $company), [
        'file' => UploadedFile::fake()->createWithContent('empleados.csv', "nombre;apellido\nAna;Pérez\n"),
    ])->assertSessionHasErrors('file');

    expect(Employee::count())->toBe(0);
});

/**
 * Creates an employee of the company with the given attributes.
 *
 * @param  array<string, mixed>  $attributes
 */
function createFilterableEmployee(Company $company, array $attributes): Employee
{
    return Employee::forceCreate([
        'last_name' => 'Pérez',
        'id_card' => fake()->unique()->numerify('##########'),
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
        'company_id' => $company->id,
        ...$attributes,
    ]);
}

/**
 * Loads the deferred employees list with the given query and returns the
 * full names in the order they are listed.
 *
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function listedEmployeeNames(Company $company, array $query = []): array
{
    $names = [];

    test()->get(route('employees.index', [$company, ...$query]))
        ->assertInertia(function (Assert $page) use (&$names) {
            $page->loadDeferredProps(function (Assert $reload) use (&$names) {
                $names = collect($reload->toArray()['props']['data']['data'])->pluck('full_name')->all();
            });
        });

    return $names;
}

test('employees can be searched by any name or the id card', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    createFilterableEmployee($company, ['first_name' => 'Ana', 'second_first_name' => 'Lucía', 'last_name' => 'Torres', 'id_card' => '1711111111']);
    createFilterableEmployee($company, ['first_name' => 'Carlos', 'last_name' => 'Mora', 'id_card' => '0922222222']);

    expect(listedEmployeeNames($company, ['search' => 'lucía']))->toBe(['Ana Lucía Torres'])
        ->and(listedEmployeeNames($company, ['search' => '09222']))->toBe(['Carlos Mora'])
        ->and(listedEmployeeNames($company, ['search' => 'ana torres']))->toBe(['Ana Lucía Torres'])
        ->and(listedEmployeeNames($company, ['search' => 'ana mora']))->toBe([]);
});

test('employees can be filtered by workspace, position and gender', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $production = createWorkspace($company, 'Producción', ['Operario', 'Supervisor']);
    $operator = $production->positions()->where('name', 'Operario')->sole();
    $administration = createWorkspace($company, 'Administración', ['Contador']);

    createFilterableEmployee($company, ['first_name' => 'Ana', 'gender' => 'female', 'workspace_id' => $production->id, 'position_id' => $operator->id]);
    createFilterableEmployee($company, ['first_name' => 'Bruno', 'gender' => 'male', 'workspace_id' => $production->id, 'position_id' => $operator->id]);
    createFilterableEmployee($company, ['first_name' => 'Carla', 'gender' => 'female', 'workspace_id' => $administration->id]);

    expect(listedEmployeeNames($company, ['workspace_id' => $production->id]))->toBe(['Ana Pérez', 'Bruno Pérez'])
        ->and(listedEmployeeNames($company, ['position_id' => $operator->id, 'gender' => 'female']))->toBe(['Ana Pérez'])
        ->and(listedEmployeeNames($company, ['gender' => 'female']))->toBe(['Ana Pérez', 'Carla Pérez']);
});

test('employees can be filtered by an age range', function () {
    $this->travelTo('2026-06-15');
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    createFilterableEmployee($company, ['first_name' => 'Joven', 'birthday' => '2006-06-16']);
    createFilterableEmployee($company, ['first_name' => 'Veinte', 'birthday' => '2006-06-15']);
    createFilterableEmployee($company, ['first_name' => 'Treinta', 'birthday' => '1996-06-15']);
    createFilterableEmployee($company, ['first_name' => 'Treintaiuno', 'birthday' => '1995-06-15']);

    expect(listedEmployeeNames($company, ['min_age' => 20, 'max_age' => 30]))->toBe(['Treinta Pérez', 'Veinte Pérez'])
        ->and(listedEmployeeNames($company, ['max_age' => 19]))->toBe(['Joven Pérez'])
        ->and(listedEmployeeNames($company, ['min_age' => 31]))->toBe(['Treintaiuno Pérez']);
});

test('employees can be sorted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    createFilterableEmployee($company, ['first_name' => 'Bruno', 'id_card' => '0300000000', 'birthday' => '1980-01-01']);
    createFilterableEmployee($company, ['first_name' => 'Ana', 'id_card' => '0200000000', 'birthday' => '2000-01-01']);
    createFilterableEmployee($company, ['first_name' => 'Carla', 'id_card' => '0100000000', 'birthday' => '1990-01-01']);

    expect(listedEmployeeNames($company))->toBe(['Ana Pérez', 'Bruno Pérez', 'Carla Pérez'])
        ->and(listedEmployeeNames($company, ['sort' => 'name', 'direction' => 'desc']))->toBe(['Carla Pérez', 'Bruno Pérez', 'Ana Pérez'])
        ->and(listedEmployeeNames($company, ['sort' => 'id_card']))->toBe(['Carla Pérez', 'Ana Pérez', 'Bruno Pérez'])
        ->and(listedEmployeeNames($company, ['sort' => 'age']))->toBe(['Ana Pérez', 'Carla Pérez', 'Bruno Pérez'])
        ->and(listedEmployeeNames($company, ['sort' => 'age', 'direction' => 'desc']))->toBe(['Bruno Pérez', 'Carla Pérez', 'Ana Pérez']);
});

test('invalid filters are ignored and the applied filters are returned', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Ana', 'Bruno']);

    $this->get(route('employees.index', [$company, 'gender' => 'x', 'min_age' => 'abc', 'max_age' => 500, 'sort' => 'password', 'direction' => 'up', 'workspace_id' => '-3', 'femo' => 'late', 'status' => 'fired']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', [
                'search' => null,
                'workspace_id' => null,
                'position_id' => null,
                'gender' => null,
                'min_age' => null,
                'max_age' => null,
                'femo' => null,
                'femo_months' => null,
                'status' => null,
                'sort' => 'name',
                'direction' => 'asc',
            ])
            ->loadDeferredProps(fn (Assert $reload) => $reload->has('data.data', 2))
        );
});

/**
 * Creates a CIUO occupation with the given code and title.
 */
function createCiuo(string $code, string $title): Ciuo
{
    return Ciuo::forceCreate(['code' => $code, 'title' => $title, 'definition' => $title, 'level' => strlen($code)]);
}

/**
 * Form data of a valid employee placed in the given workspace.
 *
 * @return array<string, mixed>
 */
function employeeFormData(Workspace $workspace, array $overrides = []): array
{
    return [
        'first_name' => 'Ana',
        'last_name' => 'Pérez',
        'id_card' => '1710034065',
        'birthday' => '1990-05-20',
        'hired_at' => '2020-01-01',
        'workspace' => ['id' => $workspace->id],
        'position' => ['id' => $workspace->positions()->first()->id],
        ...$overrides,
    ];
}

test('ciuo occupations are searched by code or title only on partial reloads', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Ana']);
    createCiuo('2211', 'Médicos generales');
    createCiuo('2212', 'Médicos especialistas');
    createCiuo('3221', 'Profesionales de enfermería de nivel medio');
    $employee = Employee::sole();

    $this->get(route('employees.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('ciuos')
            ->reloadOnly('ciuos', fn (Assert $reload) => $reload->where('ciuos', []))
        );

    $this->get(route('employees.show', [$employee, 'ciuo' => 'médicos']))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('ciuos', fn (Assert $reload) => $reload
                ->has('ciuos', 2)
                ->where('ciuos.0.code', '2211')
                ->where('ciuos.1.code', '2212')
            )
        );

    $this->get(route('employees.index', ['ciuo' => '322']))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('ciuos', fn (Assert $reload) => $reload
                ->has('ciuos', 1)
                ->where('ciuos.0.title', 'Profesionales de enfermería de nivel medio')
            )
        );
});

test('an employee is created with the ciuo occupation of the given code', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);
    $ciuo = createCiuo('8121', 'Operadores de instalaciones de procesamiento de metales');

    $this->post(route('employees.store'), employeeFormData($workspace, ['ciuo' => ['code' => '8121']]))
        ->assertSessionHasNoErrors();

    expect(Employee::sole()->ciuo_id)->toBe($ciuo->id);
});

test('the ciuo code must exist', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);

    $this->post(route('employees.store'), employeeFormData($workspace, ['ciuo' => ['code' => '9999']]))
        ->assertSessionHasErrors('ciuo.code');

    expect(Employee::count())->toBe(0);
});

test('an employee is updated and the ciuo occupation can be changed or removed', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Carlos']);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);
    $doctor = createCiuo('2211', 'Médicos generales');
    $employee = Employee::sole();
    $employee->update(['ciuo_id' => createCiuo('8121', 'Operadores')->id]);

    $this->put(route('employees.update', $employee), employeeFormData($workspace, [
        'first_name' => 'Ana',
        'id_card' => $employee->id_card,
        'ciuo' => ['code' => '2211'],
    ]))
        ->assertRedirect(route('employees.show', $employee))
        ->assertSessionHasNoErrors();

    expect($employee->refresh())
        ->first_name->toBe('Ana')
        ->workspace_id->toBe($workspace->id)
        ->ciuo_id->toBe($doctor->id);

    $this->put(route('employees.update', $employee), employeeFormData($workspace, ['id_card' => $employee->id_card]))
        ->assertSessionHasNoErrors();

    expect($employee->refresh()->ciuo_id)->toBeNull();
});

test('an employee is saved with the date the employee joined the company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);

    $this->post(route('employees.store'), employeeFormData($workspace, ['hired_at' => '2015-03-01']))
        ->assertSessionHasNoErrors();

    expect(Employee::sole()->hired_at->toDateString())->toBe('2015-03-01');
});

test('the hire date is required, after the birthday and not in the future', function (string $hireDate, string $message) {
    $this->travelTo('2026-12-16');
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);

    $this->post(route('employees.store'), employeeFormData($workspace, ['hired_at' => $hireDate]))
        ->assertSessionHasErrors(['hired_at' => $message]);

    expect(Employee::count())->toBe(0);
})->with([
    'missing' => ['', 'La fecha de ingreso es obligatoria.'],
    'before the birthday' => ['1985-01-01', 'La fecha de ingreso debe ser posterior a la fecha de nacimiento.'],
    'in the future' => ['2026-12-17', 'La fecha de ingreso no puede ser futura.'],
]);

test('the ciuo search returns every match', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = Employee::find(createCompanyWithEmployees('acme', ['Ana'])->employees()->value('id'));

    foreach (range(0, 24) as $index) {
        createCiuo(sprintf('11%02d', $index), "Ocupación {$index}");
    }
    createCiuo('2211', 'Médicos generales');
    createCiuo('3221', 'Enfermería');

    $this->get(route('employees.show', [$employee, 'ciuo' => '11']))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('ciuos', fn (Assert $reload) => $reload->has('ciuos', 26))
        );
});

test('the employee pages offer the vulnerability groups and the one in force', function () {
    $this->travelTo('2026-06-15');
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanyWithEmployees('acme', ['Ana']);
    $disability = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);
    VulnerabilityGroup::forceCreate(['slug' => 'adulto-mayor', 'name' => 'Adulto mayor']);
    $employee = Employee::sole();
    EmployeeVulnerability::create(['employee_id' => $employee->id, 'vulnerability_group_id' => $disability->id, 'valid_from' => '2025-01-01', 'valid_to' => '2025-12-31']);
    EmployeeVulnerability::create(['employee_id' => $employee->id, 'vulnerability_group_id' => $disability->id, 'valid_from' => '2026-03-01', 'notes' => 'Visual']);

    $this->get(route('employees.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->where('vulnerabilityGroups.0.name', 'Adulto mayor')
            ->where('vulnerabilityGroups.1.name', 'Discapacidad')
            ->where('employee.current_vulnerability.valid_from', '2026-03-01')
            ->where('employee.current_vulnerability.notes', 'Visual')
        );

    $this->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page->has('vulnerabilityGroups', 2));
});

test('an employee joins the vulnerability group from today', function () {
    $this->travelTo('2026-06-15');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = Employee::find(createCompanyWithEmployees('acme', ['Ana'])->employees()->value('id'));
    $group = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);

    $this->put(route('employees.vulnerability', $employee), [
        'vulnerability_group_id' => $group->id,
        'valid_to' => '2026-12-31',
        'notes' => 'Auditiva',
    ])
        ->assertRedirect(route('employees.show', $employee))
        ->assertSessionHasNoErrors();

    expect(EmployeeVulnerability::sole())
        ->employee_id->toBe($employee->id)
        ->vulnerability_group_id->toBe($group->id)
        ->valid_from->toDateString()->toBe('2026-06-15')
        ->valid_to->toDateString()->toBe('2026-12-31')
        ->notes->toBe('Auditiva');
});

test('the employee data form does not touch the vulnerability group', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Ana']);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);
    $group = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);
    $employee = Employee::sole();
    EmployeeVulnerability::create(['employee_id' => $employee->id, 'vulnerability_group_id' => $group->id, 'valid_from' => '2026-01-10']);

    $this->put(route('employees.update', $employee), employeeFormData($workspace, [
        'id_card' => $employee->id_card,
        'vulnerability_group_id' => '',
    ]))->assertSessionHasNoErrors();

    expect($employee->currentVulnerability()->sole()->vulnerability_group_id)->toBe($group->id);
});

test('the vulnerability group must exist and its end date cannot be past', function () {
    $this->travelTo('2026-06-15');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = Employee::find(createCompanyWithEmployees('acme', ['Ana'])->employees()->value('id'));

    $this->put(route('employees.vulnerability', $employee), [
        'vulnerability_group_id' => 999,
        'valid_to' => '2026-06-14',
    ])->assertSessionHasErrors(['vulnerability_group_id', 'valid_to']);

    expect(EmployeeVulnerability::count())->toBe(0);
});

test('the vulnerability group of an employee of another company cannot be changed', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanyWithEmployees('acme', []);
    $employee = Employee::find(createCompanyWithEmployees('otra', ['Ana'])->employees()->value('id'));
    $group = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);

    $this->put(route('employees.vulnerability', $employee), ['vulnerability_group_id' => $group->id])
        ->assertNotFound();

    expect(EmployeeVulnerability::count())->toBe(0);
});

test('keeping the vulnerability group keeps its start date', function () {
    $this->travelTo('2026-06-15');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = Employee::find(createCompanyWithEmployees('acme', ['Ana'])->employees()->value('id'));
    $group = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);
    $vulnerability = EmployeeVulnerability::create(['employee_id' => $employee->id, 'vulnerability_group_id' => $group->id, 'valid_from' => '2026-01-10']);

    $this->put(route('employees.vulnerability', $employee), [
        'vulnerability_group_id' => $group->id,
        'valid_to' => '2026-09-30',
        'notes' => 'Revisar',
    ])->assertSessionHasNoErrors();

    expect(EmployeeVulnerability::sole())
        ->id->toBe($vulnerability->id)
        ->valid_from->toDateString()->toBe('2026-01-10')
        ->valid_to->toDateString()->toBe('2026-09-30')
        ->notes->toBe('Revisar');
});

test('changing or removing the vulnerability group ends the one in force', function () {
    $this->travelTo('2026-06-15');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = Employee::find(createCompanyWithEmployees('acme', ['Ana'])->employees()->value('id'));
    $disability = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);
    $elderly = VulnerabilityGroup::forceCreate(['slug' => 'adulto-mayor', 'name' => 'Adulto mayor']);
    $previous = EmployeeVulnerability::create(['employee_id' => $employee->id, 'vulnerability_group_id' => $disability->id, 'valid_from' => '2026-01-10']);

    $this->put(route('employees.vulnerability', $employee), ['vulnerability_group_id' => $elderly->id])
        ->assertSessionHasNoErrors();

    expect($previous->refresh()->valid_to->toDateString())->toBe('2026-06-14')
        ->and($employee->currentVulnerability()->sole())
        ->vulnerability_group_id->toBe($elderly->id)
        ->valid_from->toDateString()->toBe('2026-06-15');

    $this->put(route('employees.vulnerability', $employee), ['vulnerability_group_id' => ''])
        ->assertSessionHasNoErrors();

    expect($employee->currentVulnerability()->exists())->toBeFalse()
        ->and(EmployeeVulnerability::pluck('vulnerability_group_id')->all())->toBe([$disability->id]);
});

/**
 * Attaches to the employee a FEMO document uploaded on the given date.
 */
function femoDocumentAt(Employee $employee, string $date, string $key = FemoService::EVALUATION_KEY): void
{
    $employee->documents()->forceCreate([
        'key' => $key,
        'filename' => 'femo.pdf',
        'filepath' => "{$employee->id}-{$date}.pdf",
        'sha256' => hash('sha256', "{$employee->id}-{$date}"),
        'created_at' => $date,
    ]);
}

test('employees are filtered by a femo evaluation missing, older than a year or up to date', function () {
    $this->travelTo('2026-12-16 12:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    createFilterableEmployee($company, ['first_name' => 'Ana']);
    femoDocumentAt(createFilterableEmployee($company, ['first_name' => 'Bruno']), '2024-06-01');
    femoDocumentAt(createFilterableEmployee($company, ['first_name' => 'Carla']), '2025-12-16 12:00');
    femoDocumentAt(createFilterableEmployee($company, ['first_name' => 'Diego']), '2026-06-01');
    $elena = createFilterableEmployee($company, ['first_name' => 'Elena']);
    femoDocumentAt($elena, '2024-06-01');
    femoDocumentAt($elena, '2026-03-01');
    femoDocumentAt(createFilterableEmployee($company, ['first_name' => 'Fabio']), '2026-06-01', FemoService::CERTIFICATE_KEY);

    expect(listedEmployeeNames($company, ['femo' => 'pending']))
        ->toBe(['Ana Pérez', 'Fabio Pérez'])
        ->and(listedEmployeeNames($company, ['femo' => 'expired']))
        ->toBe(['Bruno Pérez', 'Carla Pérez'])
        ->and(listedEmployeeNames($company, ['femo' => 'up_to_date']))
        ->toBe(['Diego Pérez', 'Elena Pérez']);
});

test('employees are filtered by a femo evaluation expiring within the chosen months', function () {
    $this->travelTo('2026-12-16 12:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    createFilterableEmployee($company, ['first_name' => 'Ana']);
    femoDocumentAt(createFilterableEmployee($company, ['first_name' => 'Bruno']), '2025-12-01');
    femoDocumentAt(createFilterableEmployee($company, ['first_name' => 'Carla']), '2026-01-10');
    femoDocumentAt(createFilterableEmployee($company, ['first_name' => 'Diego']), '2026-04-01');
    femoDocumentAt(createFilterableEmployee($company, ['first_name' => 'Elena']), '2026-11-01');

    expect(listedEmployeeNames($company, ['femo' => 'expiring', 'femo_months' => 1]))->toBe(['Carla Pérez'])
        ->and(listedEmployeeNames($company, ['femo' => 'expiring']))->toBe(['Carla Pérez'])
        ->and(listedEmployeeNames($company, ['femo' => 'expiring', 'femo_months' => 4]))->toBe(['Carla Pérez', 'Diego Pérez'])
        ->and(listedEmployeeNames($company, ['femo' => 'expiring', 'femo_months' => 12]))->toBe(['Carla Pérez', 'Diego Pérez', 'Elena Pérez']);
});

test('the months of the expiring femo filter default to two and stay within a year', function (array $query, ?int $months) {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);

    $this->get(route('employees.index', [$company, ...$query]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('filters.femo_months', $months));
})->with([
    'default' => [['femo' => 'expiring'], 2],
    'chosen' => [['femo' => 'expiring', 'femo_months' => '6'], 6],
    'too many' => [['femo' => 'expiring', 'femo_months' => '13'], 2],
    'not a number' => [['femo' => 'expiring', 'femo_months' => 'x'], 2],
    'other femo filter' => [['femo' => 'pending', 'femo_months' => '6'], null],
]);

test('the employees list shows the aptitude and the dates of the last and next femo evaluation', function () {
    $this->travelTo('2026-12-16 12:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    createFilterableEmployee($company, ['first_name' => 'Ana']);
    $bruno = createFilterableEmployee($company, ['first_name' => 'Bruno', 'work_aptitude' => WorkAptitude::FIT_WITH_RESTRICTIONS]);
    femoDocumentAt($bruno, '2026-03-01');

    $this->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('data.data.0.last_femo_at', null)
            ->where('data.data.0.next_femo_at', null)
            ->where('data.data.0.femo_pending', true)
            ->where('data.data.1.work_aptitude', 'fit_with_restrictions')
            ->where('data.data.1.last_femo_at', '2026-03-01')
            ->where('data.data.1.next_femo_at', '2027-03-01')
            ->where('data.data.1.femo_pending', false)
        ));

    $this->get(route('employees.show', $bruno))
        ->assertInertia(fn (Assert $page) => $page
            ->where('employee.next_femo_at', '2027-03-01')
            ->where('employee.femo_pending', false)
        );
});

test('a dismissed employee leaves the list but keeps their record and history', function () {
    $this->travelTo('2026-12-16');
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Ana', 'Luis']);
    $ana = Employee::where('first_name', 'Ana')->sole();
    $absence = $ana->absence()->create(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-02', 'cause' => 'common_illness']);

    $this->post(route('employees.dismiss', $ana), ['fired_at' => '2026-12-15'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.show', $ana));

    $this->assertNotSoftDeleted($ana);
    expect($ana->refresh()->fired_at->toDateString())->toBe('2026-12-15')
        ->and(listedEmployeeNames($company))->toBe(['Luis Pérez'])
        ->and(listedEmployeeNames($company, ['status' => 'dismissed']))->toBe(['Ana Pérez'])
        ->and($absence->refresh()->employee->is($ana))->toBeTrue();
    $this->get(route('employees.show', $ana))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('employee.fired_at', '2026-12-15'));
});

test('a dismissed employee is readmitted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Ana']);
    $ana = Employee::sole();
    $ana->update(['fired_at' => '2026-03-10']);

    $this->post(route('employees.readmit', $ana))
        ->assertRedirect(route('employees.show', $ana));

    expect($ana->refresh()->fired_at)->toBeNull()
        ->and(listedEmployeeNames($company))->toBe(['Ana Pérez']);
});

test('the dismissal date is required, not in the future nor before the hire date', function (array $data, array $errors) {
    $this->travelTo('2026-12-16');
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanyWithEmployees('acme', ['Ana']);
    $ana = Employee::sole();
    $ana->update(['hired_at' => '2024-03-01']);

    $this->post(route('employees.dismiss', $ana), $data)->assertSessionHasErrors($errors);

    expect($ana->refresh()->fired_at)->toBeNull();
})->with([
    'missing' => [[], ['fired_at' => 'Ingresa la fecha de despido.']],
    'future' => [['fired_at' => '2026-12-17'], ['fired_at' => 'La fecha de despido no puede ser futura.']],
    'before hire' => [['fired_at' => '2024-02-29'], ['fired_at' => 'La fecha de despido no puede ser anterior a la fecha de ingreso.']],
]);

test('an employee of another company cannot be dismissed nor readmitted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanyWithEmployees('acme', []);
    createCompanyWithEmployees('otra', ['Zoila', 'Zenón']);
    [$zoila, $zenon] = Employee::orderBy('id')->get()->all();
    $zenon->update(['fired_at' => '2026-01-01']);

    $this->post(route('employees.dismiss', $zoila), ['fired_at' => '2026-01-01'])->assertNotFound();
    $this->post(route('employees.readmit', $zenon))->assertNotFound();

    expect($zoila->refresh()->fired_at)->toBeNull()
        ->and($zenon->refresh()->fired_at)->not->toBeNull();
});

test('dismissing and readmitting an employee need the permission to delete employees', function () {
    $user = User::factory()->create();
    $company = createCompanyWithEmployees('acme', ['Ana', 'Luis']);
    assignCompanyRole($user, $company, 'recepcion');
    Role::findByName('recepcion', 'web')->givePermissionTo(Permission::findOrCreate('read.employees', 'web'));
    [$ana, $luis] = Employee::orderBy('id')->get()->all();
    $luis->update(['fired_at' => '2026-01-01']);

    $this->actingAs($user)
        ->post(route('employees.dismiss', $ana), ['fired_at' => '2026-01-01'])
        ->assertForbidden();
    $this->post(route('employees.readmit', $luis))->assertForbidden();

    expect($ana->refresh()->fired_at)->toBeNull()
        ->and($luis->refresh()->fired_at)->not->toBeNull();
});

test('the id card of a dismissed employee is not registered again', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', ['Ana']);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);
    $ana = Employee::sole();
    $ana->update(['fired_at' => '2026-01-01']);

    $this->post(route('employees.store'), employeeFormData($workspace, ['id_card' => $ana->id_card]))
        ->assertSessionHasErrors(['id_card' => 'Ya existe un empleado con esta cédula. Si fue despedido, búscalo en «Despedidos» y readmítelo.']);
});

test('a new employee needs a valid id card', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createCompanyWithEmployees('acme', []);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);

    $this->post(route('employees.store'), employeeFormData($workspace, ['id_card' => '1710034066']))
        ->assertSessionHasErrors(['id_card' => 'La cédula no es válida.']);
});

/**
 * Timeline events of the employee page, once the deferred prop loads.
 *
 * @return list<array<string, mixed>>
 */
function employeeTimeline(Employee $employee): array
{
    $events = [];

    test()->get(route('employees.show', $employee))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$events) {
            $page->missing('timeline')->loadDeferredProps(function (Assert $reload) use (&$events) {
                $events = $reload->toArray()['props']['timeline'];
            });
        });

    return $events;
}

test('the employee page shows their history, the latest first', function () {
    $this->travelTo('2026-12-16');
    $this->actingAs(User::factory()->superAdmin()->create());
    createCompanyWithEmployees('acme', ['Ana']);
    $ana = Employee::sole();
    $ana->update(['hired_at' => '2020-03-02', 'fired_at' => '2026-12-10']);
    $snapshot = ['evaluation_type' => 'newspaper', 'attended_at' => '2026-02-05', 'aptitude' => 'fit_with_restrictions', 'diagnoses' => [['code' => 'J45']]];
    foreach ([FemoService::EVALUATION_KEY => 'evaluacion.pdf', FemoService::CERTIFICATE_KEY => 'certificado.pdf'] as $key => $filename) {
        $ana->documents()->create(['key' => $key, 'filename' => $filename, 'filepath' => $filename, 'sha256' => hash('sha256', $filename), 'snapshot' => $snapshot]);
    }
    $ana->documents()->forceCreate(['key' => 'other', 'filename' => 'contrato.pdf', 'filepath' => 'contrato.pdf', 'sha256' => hash('sha256', 'contrato'), 'created_at' => '2020-03-02 10:00']);
    $ana->absence()->create(['starts_on' => '2026-06-01', 'ends_on' => '2026-06-03', 'cause' => 'common_illness']);
    $group = VulnerabilityGroup::forceCreate(['slug' => 'embarazo', 'name' => 'Embarazo']);
    $ana->employeeVulnerability()->create(['vulnerability_group_id' => $group->id, 'valid_from' => '2025-01-10', 'valid_to' => '2025-10-10']);

    $events = employeeTimeline($ana);

    expect(array_map(fn (array $event) => [$event['date'], $event['type']], $events))->toBe([
        ['2026-12-10', 'fired'],
        ['2026-06-01', 'absence'],
        ['2026-02-05', 'femo'],
        ['2025-10-10', 'vulnerability_end'],
        ['2025-01-10', 'vulnerability_start'],
        ['2020-03-02', 'document'],
        ['2020-03-02', 'hired'],
    ])
        ->and($events[1])->toMatchArray(['title' => 'Ausencia · Enfermedad común', 'detail' => '3 días, hasta el 03/06/2026'])
        ->and($events[2]['title'])->toStartWith('Evaluación FEMO · ')
        ->and($events[2]['detail'])->toBe('Apto con restricciones')
        ->and(array_column($events[2]['documents'], 'filename'))->toBe(['evaluacion.pdf', 'certificado.pdf'])
        ->and(json_encode($events))->not->toContain('J45');
});

test('the history leaves out absences for a user who cannot read them', function () {
    $user = User::factory()->create();
    $company = createCompanyWithEmployees('acme', ['Ana']);
    assignCompanyRole($user, $company, 'recepcion');
    Role::findByName('recepcion', 'web')->givePermissionTo(Permission::findOrCreate('read.employees', 'web'));
    $ana = Employee::sole();
    $ana->absence()->create(['starts_on' => '2026-06-01', 'ends_on' => '2026-06-03', 'cause' => 'common_illness']);

    $this->actingAs($user);

    expect(array_column(employeeTimeline($ana), 'type'))->toBe(['hired']);
});
