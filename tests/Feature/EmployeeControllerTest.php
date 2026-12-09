<?php

use App\Enums\RiskLevel;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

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
            'id_card' => sprintf('%010d', $company->id * 1000 + $index),
            'birthday' => '1990-01-01',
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
    $this->actingAs(User::factory()->create());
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

test('workspaces and positions are loaded only on partial reloads', function () {
    $this->actingAs(User::factory()->create());
    $company = createCompanyWithEmployees('acme', []);
    $production = createWorkspace($company, 'Producción', ['Operario', 'Supervisor']);
    createWorkspace($company, 'Administración', ['Contador']);
    $otherWorkspace = createWorkspace(createCompanyWithEmployees('otra', []), 'Bodega', ['Bodeguero']);

    $this->get(route('employees.index', $company))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('workspaces')
            ->missing('positions')
            ->reloadOnly('workspaces', fn (Assert $reload) => $reload
                ->has('workspaces', 2)
                ->where('workspaces.0.name', 'Administración')
                ->where('workspaces.1.name', 'Producción')
            )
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
    $this->actingAs(User::factory()->create());
    $company = createCompanyWithEmployees('acme', ['Ana']);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);
    $employee = Employee::sole();
    $employee->update(['workspace_id' => $workspace->id, 'position_id' => $workspace->positions()->sole()->id]);

    $this->get(route('employees.show', [$company, $employee]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('employees/show')
            ->where('company.slug', 'acme')
            ->where('employee.id', $employee->id)
            ->where('employee.full_name', 'Ana Pérez')
            ->where('employee.workspace.name', 'Producción')
            ->where('employee.position.name', 'Operario')
            ->has('employee.documents', 0)
        );
});

test('an employee is not shown through another company', function () {
    $this->actingAs(User::factory()->create());
    createCompanyWithEmployees('acme', ['Ana']);
    $otherCompany = createCompanyWithEmployees('otra', []);

    $this->get(route('employees.show', [$otherCompany, Employee::sole()]))->assertNotFound();
});

test('positions are empty when no workspace is given', function () {
    $this->actingAs(User::factory()->create());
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
    $this->actingAs(User::factory()->create());
    $company = createCompanyWithEmployees('acme', []);
    $workspace = createWorkspace($company, 'Producción', ['Operario']);
    $position = $workspace->positions()->sole();

    $this->post(route('employees.store', $company), [
        'first_name' => 'Ana',
        'second_first_name' => 'María',
        'last_name' => 'Pérez',
        'id_card' => '1712345678',
        'birthday' => '1990-05-20',
        'email' => 'ana@acme.com',
        'phone' => '0991234567',
        'gender' => 'female',
        'workspace' => ['id' => $workspace->id],
        'position' => ['id' => $position->id],
    ])
        ->assertRedirect(route('employees.index', $company))
        ->assertSessionHasNoErrors();

    $employee = Employee::sole();

    expect($employee->company_id)->toBe($company->id)
        ->and($employee->first_name)->toBe('Ana')
        ->and($employee->id_card)->toBe('1712345678')
        ->and($employee->birthday->toDateString())->toBe('1990-05-20')
        ->and($employee->gender->value)->toBe('female')
        ->and($employee->workspace_id)->toBe($workspace->id)
        ->and($employee->position_id)->toBe($position->id);
});

test('an employee requires valid data', function () {
    $this->actingAs(User::factory()->create());
    $company = createCompanyWithEmployees('acme', ['Carlos']);
    $existingIdCard = Employee::sole()->id_card;

    $this->post(route('employees.store', $company), [
        'first_name' => '',
        'last_name' => '',
        'id_card' => $existingIdCard,
        'birthday' => 'no-es-una-fecha',
        'email' => 'no-es-un-correo',
        'gender' => 'desconocido',
    ])->assertSessionHasErrors(['first_name', 'last_name', 'id_card', 'birthday', 'email', 'gender', 'workspace.id', 'position.id']);

    expect(Employee::count())->toBe(1);
});

test('the position must belong to the selected workspace of the company', function () {
    $this->actingAs(User::factory()->create());
    $company = createCompanyWithEmployees('acme', []);
    $production = createWorkspace($company, 'Producción', ['Operario']);
    $administration = createWorkspace($company, 'Administración', ['Contador']);
    $otherWorkspace = createWorkspace(createCompanyWithEmployees('otra', []), 'Bodega', ['Bodeguero']);

    $employee = [
        'first_name' => 'Ana',
        'last_name' => 'Pérez',
        'id_card' => '1712345678',
        'birthday' => '1990-05-20',
    ];

    $this->post(route('employees.store', $company), [
        ...$employee,
        'workspace' => ['id' => $production->id],
        'position' => ['id' => $administration->positions()->sole()->id],
    ])->assertSessionHasErrors('position.id');

    $this->post(route('employees.store', $company), [
        ...$employee,
        'workspace' => ['id' => $otherWorkspace->id],
        'position' => ['id' => $otherWorkspace->positions()->sole()->id],
    ])->assertSessionHasErrors('workspace.id');

    expect(Employee::count())->toBe(0);
});

test('an id card cannot be repeated even in another company', function () {
    $this->actingAs(User::factory()->create());
    createCompanyWithEmployees('acme', ['Carlos']);
    $otherCompany = createCompanyWithEmployees('otra', []);
    $workspace = createWorkspace($otherCompany, 'Producción', ['Operario']);

    $this->post(route('employees.store', $otherCompany), [
        'first_name' => 'Carlos',
        'last_name' => 'Pérez',
        'id_card' => Employee::sole()->id_card,
        'birthday' => '1985-01-01',
        'workspace' => ['id' => $workspace->id],
        'position' => ['id' => $workspace->positions()->sole()->id],
    ])->assertSessionHasErrors('id_card');

    expect($otherCompany->employees()->count())->toBe(0);
});

test('employees can be imported from a csv file', function () {
    $this->actingAs(User::factory()->create());
    $company = createCompanyWithEmployees('acme', []);

    $csv = "\u{FEFF}primer_nombre;segundo_nombre;primer_apellido;segundo_apellido;cedula;fecha_nacimiento;telefono;email;genero\n"
        ."Ana;María;Pérez;Gómez;1712345678;1990-05-20;0991234567;ana@acme.com;femenino\n"
        ."Carlos;;Torres;;0923456789;15/08/1985;;;M\n"
        ."\n";

    $this->post(route('employees.import', $company), [
        'file' => UploadedFile::fake()->createWithContent('empleados.csv', $csv),
    ])
        ->assertRedirect(route('employees.index', $company))
        ->assertSessionHasNoErrors();

    $employees = $company->employees()->orderBy('first_name')->get();

    expect($employees)->toHaveCount(2)
        ->and($employees[0]->second_first_name)->toBe('María')
        ->and($employees[0]->gender->value)->toBe('female')
        ->and($employees[1]->second_first_name)->toBeNull()
        ->and($employees[1]->birthday->toDateString())->toBe('1985-08-15')
        ->and($employees[1]->gender->value)->toBe('male');
});

test('no employee is imported when a row is invalid', function () {
    $this->actingAs(User::factory()->create());
    $company = createCompanyWithEmployees('acme', ['Carlos']);
    $existingIdCard = Employee::sole()->id_card;

    $csv = "primer_nombre,primer_apellido,cedula,fecha_nacimiento\n"
        ."Ana,Pérez,1712345678,1990-05-20\n"
        .",Torres,{$existingIdCard},1985-08-15\n"
        ."Luis,Mora,1712345678,1980-01-01\n";

    $this->post(route('employees.import', $company), [
        'file' => UploadedFile::fake()->createWithContent('empleados.csv', $csv),
    ])->assertSessionHasErrors(['rows.3', 'rows.4'])
        ->assertSessionDoesntHaveErrors(['rows.2']);

    expect(Employee::count())->toBe(1);
});

test('the csv file must have the required columns', function () {
    $this->actingAs(User::factory()->create());
    $company = createCompanyWithEmployees('acme', []);

    $this->post(route('employees.import', $company), [
        'file' => UploadedFile::fake()->createWithContent('empleados.csv', "nombre;apellido\nAna;Pérez\n"),
    ])->assertSessionHasErrors('file');

    expect(Employee::count())->toBe(0);
});
