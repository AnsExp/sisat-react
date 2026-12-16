<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates a company identified by the given slug.
 */
function createStructureCompany(string $slug): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    return Company::forceCreate([
        'name' => "Empresa {$slug}",
        'slug' => $slug,
        'ruc' => str_pad((string) crc32($slug), 13, '0', STR_PAD_LEFT),
        'ciiu_id' => $ciiu->id,
    ]);
}

/**
 * Creates an employee of the company in the given workspace and position.
 */
function createStructureEmployee(Company $company, ?Workspace $workspace = null, ?Position $position = null): Employee
{
    return Employee::forceCreate([
        'first_name' => fake()->firstName(),
        'last_name' => fake()->lastName(),
        'id_card' => fake()->unique()->numerify('##########'),
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
        'company_id' => $company->id,
        'workspace_id' => $workspace?->id,
        'position_id' => $position?->id,
    ]);
}

test('guests are redirected to the login page', function () {
    $company = createStructureCompany('acme');

    $this->get(route('workspaces.index'))->assertRedirect(route('login'));
});

test('workspaces are listed with their positions and employee counts', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');

    $production = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $operator = Position::forceCreate(['name' => 'Operario', 'workspace_id' => $production->id]);
    $supervisor = Position::forceCreate(['name' => 'Supervisor', 'workspace_id' => $production->id]);
    Workspace::forceCreate(['name' => 'Administración', 'company_id' => $company->id]);

    createStructureEmployee($company, $production, $operator);
    createStructureEmployee($company, $production, $operator);
    createStructureEmployee($company, $production, $supervisor);
    createStructureEmployee($company, $production);
    createStructureEmployee($company);

    $otherCompany = createStructureCompany('otra');
    Workspace::forceCreate(['name' => 'Bodega', 'company_id' => $otherCompany->id]);
    createStructureEmployee($otherCompany);

    $this->get(route('workspaces.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('workspaces/index')
            ->where('company.slug', 'acme')
            ->where('employeesCount', 5)
            ->where('unassignedEmployeesCount', 1)
            ->has('workspaces', 2)
            ->where('workspaces.0.name', 'Administración')
            ->where('workspaces.0.employees_count', 0)
            ->has('workspaces.0.positions', 0)
            ->where('workspaces.1.name', 'Producción')
            ->where('workspaces.1.employees_count', 4)
            ->where('workspaces.1.positions_count', 2)
            ->where('workspaces.1.positions.0.name', 'Operario')
            ->where('workspaces.1.positions.0.employees_count', 2)
            ->where('workspaces.1.positions.1.name', 'Supervisor')
            ->where('workspaces.1.positions.1.employees_count', 1)
        );
});

test('a workspace can be created', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');

    $this->post(route('workspaces.store'), ['name' => 'Producción'])
        ->assertRedirect(route('workspaces.index'))
        ->assertSessionHasNoErrors();

    expect($company->workspaces()->sole()->name)->toBe('Producción');
});

test('a workspace name is unique within the company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $otherCompany = createStructureCompany('otra');

    $this->post(route('workspaces.store'), ['name' => 'Producción'])
        ->assertSessionHasErrors('name');

    $this->withSession(['current_company_id' => $otherCompany->id])
        ->post(route('workspaces.store'), ['name' => 'Producción'])
        ->assertSessionHasNoErrors();

    $this->withSession(['current_company_id' => $company->id])
        ->post(route('workspaces.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(Workspace::count())->toBe(2);
});

test('a workspace without employees is deleted with its positions', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $workspace = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    Position::forceCreate(['name' => 'Operario', 'workspace_id' => $workspace->id]);

    $this->delete(route('workspaces.destroy', [$workspace]))
        ->assertRedirect(route('workspaces.index'))
        ->assertSessionHasNoErrors();

    expect(Workspace::count())->toBe(0)
        ->and(Position::count())->toBe(0);
});

test('a workspace with employees can not be deleted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $workspace = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    createStructureEmployee($company, $workspace);

    $this->delete(route('workspaces.destroy', [$workspace]))
        ->assertSessionHasErrors('workspace');

    expect(Workspace::count())->toBe(1);
});

test('a workspace of another company can not be deleted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $otherWorkspace = Workspace::forceCreate(['name' => 'Bodega', 'company_id' => createStructureCompany('otra')->id]);

    $this->delete(route('workspaces.destroy', [$otherWorkspace]))->assertNotFound();

    expect(Workspace::count())->toBe(1);
});

test('a position can be created in a workspace', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $workspace = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    Position::forceCreate(['name' => 'Operario', 'workspace_id' => $workspace->id]);

    $this->post(route('positions.store', [$workspace]), ['name' => 'Supervisor'])
        ->assertRedirect(route('workspaces.index'))
        ->assertSessionHasNoErrors();

    $this->post(route('positions.store', [$workspace]), ['name' => 'Operario'])
        ->assertSessionHasErrors('name');

    expect($workspace->positions()->pluck('name')->sort()->values()->all())->toBe(['Operario', 'Supervisor']);
});

test('a position without employees can be deleted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $workspace = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $position = Position::forceCreate(['name' => 'Operario', 'workspace_id' => $workspace->id]);

    $this->delete(route('positions.destroy', [$workspace, $position]))
        ->assertRedirect(route('workspaces.index'))
        ->assertSessionHasNoErrors();

    expect(Position::count())->toBe(0);
});

test('a position with employees can not be deleted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $workspace = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $position = Position::forceCreate(['name' => 'Operario', 'workspace_id' => $workspace->id]);
    createStructureEmployee($company, $workspace, $position);

    $this->delete(route('positions.destroy', [$workspace, $position]))
        ->assertSessionHasErrors('position');

    expect(Position::count())->toBe(1);
});

test('a position is only reachable through its own workspace', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $production = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $administration = Workspace::forceCreate(['name' => 'Administración', 'company_id' => $company->id]);
    $position = Position::forceCreate(['name' => 'Operario', 'workspace_id' => $production->id]);

    $this->delete(route('positions.destroy', [$administration, $position]))->assertNotFound();

    expect(Position::count())->toBe(1);
});

test('a workspace can be renamed', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $workspace = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    Workspace::forceCreate(['name' => 'Administración', 'company_id' => $company->id]);

    $this->put(route('workspaces.update', [$workspace]), ['name' => 'Administración'])
        ->assertSessionHasErrors('name');

    $this->put(route('workspaces.update', [$workspace]), ['name' => 'Producción'])
        ->assertSessionHasNoErrors();

    $this->put(route('workspaces.update', [$workspace]), ['name' => 'Planta'])
        ->assertRedirect(route('workspaces.index'))
        ->assertSessionHasNoErrors();

    expect($workspace->refresh()->name)->toBe('Planta');
});

test('a position can be renamed', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $workspace = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $position = Position::forceCreate(['name' => 'Operario', 'workspace_id' => $workspace->id]);
    Position::forceCreate(['name' => 'Supervisor', 'workspace_id' => $workspace->id]);

    $this->put(route('positions.update', [$workspace, $position]), ['name' => 'Supervisor'])
        ->assertSessionHasErrors('name');

    $this->put(route('positions.update', [$workspace, $position]), ['name' => 'Operario de línea'])
        ->assertRedirect(route('workspaces.index'))
        ->assertSessionHasNoErrors();

    expect($position->refresh()->name)->toBe('Operario de línea');
});

test('a workspace of another company can not be renamed', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $otherWorkspace = Workspace::forceCreate(['name' => 'Bodega', 'company_id' => createStructureCompany('otra')->id]);

    $this->put(route('workspaces.update', [$otherWorkspace]), ['name' => 'Planta'])->assertNotFound();

    expect($otherWorkspace->refresh()->name)->toBe('Bodega');
});

test('a position name can be repeated in another workspace', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createStructureCompany('acme');
    $production = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $administration = Workspace::forceCreate(['name' => 'Administración', 'company_id' => $company->id]);
    Position::forceCreate(['name' => 'Supervisor', 'workspace_id' => $production->id]);

    $this->post(route('positions.store', [$administration]), ['name' => 'Supervisor'])
        ->assertSessionHasNoErrors();

    expect($administration->positions()->sole()->name)->toBe('Supervisor');
});
