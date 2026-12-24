<?php

use App\Enums\CompanyRole;
use App\Enums\WorkStaff;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
});

/**
 * A user with the role in the company of the test.
 */
function userWithRole(string $role): User
{
    $user = User::factory()->create();
    assignCompanyRole($user, test()->company, $role);

    return $user;
}

/**
 * The fixture activity that stores its result, in the charge of the staff.
 *
 * @return array{0: SisatModule, 1: SisatActivity}
 */
function createResultActivity(WorkStaff $responsable): array
{
    require_once __DIR__.'/../Fixtures/SisatActivityClasses.php';

    $module = SisatModule::forceCreate(['name' => 'Resultados', 'slug' => 'prueba-resultados']);
    $activity = SisatActivity::forceCreate([
        'name' => 'Con servicio',
        'slug' => 'prueba-con-servicio',
        'sisat_module_id' => $module->id,
        'responsable' => $responsable,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);

    return [$module, $activity];
}

test('each role opens only the pages its permissions allow', function (string $role, string $route, int $status) {
    $this->actingAs(userWithRole($role))
        ->get(route($route))
        ->assertStatus($status);
})->with([
    'manager on the dashboard' => ['manager', 'dashboard', 200],
    'manager on the employees' => ['manager', 'employees.index', 200],
    'manager on the employees dashboard' => ['manager', 'employees.dashboard', 200],
    'manager on the femo' => ['manager', 'femo.index', 403],
    'manager on the companies' => ['manager', 'companies.index', 403],
    'monitor on the sisat' => ['monitor', 'sisat.show', 200],
    'monitor on the dashboard' => ['monitor', 'dashboard', 200],
    'medical on the dashboard' => ['medical', 'dashboard', 200],
    'monitor on the employees' => ['monitor', 'employees.index', 403],
    'monitor on the absences' => ['monitor', 'absences.index', 403],
    'medical on the femo' => ['medical', 'femo.index', 200],
    'medical on the employees' => ['medical', 'employees.index', 200],
    'medical on the vulnerability groups' => ['medical', 'vulnerability-groups.index', 200],
    'medical on the workspaces' => ['medical', 'workspaces.index', 403],
    'medical on the company info' => ['medical', 'info.show', 403],
]);

test('the manager is read-only: no route that writes accepts any of their permissions', function () {
    $writes = collect(Route::getRoutes()->getRoutes())
        ->reject(fn (RouteDefinition $route) => in_array('GET', $route->methods(), true))
        ->mapWithKeys(fn (RouteDefinition $route) => [
            $route->getName() ?? $route->uri() => collect($route->gatherMiddleware())
                ->filter(fn (mixed $middleware) => is_string($middleware) && str_starts_with($middleware, 'permission:'))
                ->flatMap(fn (string $middleware) => explode('|', substr($middleware, strlen('permission:'))))
                ->all(),
        ])
        ->filter();

    expect($writes->keys()->all())->toContain('employees.store', 'absences.store', 'info.logo', 'sisat.result');

    foreach ($writes as $route => $permissions) {
        expect(array_intersect($permissions, CompanyRole::MANAGER->permissions()))->toBeEmpty("The manager can use {$route}.");
    }
});

test('the manager gets a 403 when writing', function (string $method, string $route) {
    $this->actingAs(userWithRole('manager'))
        ->{$method}(route($route))
        ->assertForbidden();
})->with([
    'company info' => ['put', 'info.update'],
    'company logo' => ['post', 'info.logo'],
    'employees' => ['post', 'employees.store'],
    'import of employees' => ['post', 'employees.import'],
    'workspaces' => ['post', 'workspaces.store'],
    'holidays' => ['post', 'holidays.store'],
    'trainings' => ['post', 'trainings.store'],
    'risk matrices' => ['post', 'risk-matrices.store'],
]);

test('the super admin opens every page', function (string $route) {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route($route))
        ->assertOk();
})->with(['dashboard', 'employees.index', 'femo.index', 'companies.index', 'workspaces.index', 'users.index']);

test('the result of a sisat activity needs the permission of the staff in charge of it', function (WorkStaff $responsable, string $allowedRole, string $deniedRole) {
    [$module, $activity] = createResultActivity($responsable);

    $this->actingAs(userWithRole($deniedRole))
        ->post(route('sisat.result', [$module, $activity]), ['score' => 80])
        ->assertForbidden();

    expect(SisatResult::count())->toBe(0);

    $this->actingAs(userWithRole($allowedRole))
        ->post(route('sisat.result', [$module, $activity]), ['score' => 80])
        ->assertRedirect();

    expect(SisatResult::sole()->data)->toBe(['score' => 80]);
})->with([
    'security activity' => [WorkStaff::SECURITY_MONITOR, 'monitor', 'medical'],
    'medical activity' => [WorkStaff::PROFESSIONAL_MEDICAL, 'medical', 'monitor'],
]);

test('a role without any sisat update permission can not store results', function () {
    [$module, $activity] = createResultActivity(WorkStaff::SECURITY_MONITOR);

    $this->actingAs(userWithRole('manager'))
        ->post(route('sisat.result', [$module, $activity]), ['score' => 80])
        ->assertForbidden();

    expect(SisatResult::count())->toBe(0);
});
