<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use App\Modules\ActivityCalculator;
use App\Modules\ModuleChecker;
use Database\Seeders\SisatSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ModuleChecker::flush();
    ActivityCalculator::flush();
});

/**
 * Creates an activity that applies only to companies of the given risk
 * levels. Its slugs have no calculator class, so a result completes it.
 *
 * @param  list<string>  $levels
 */
function createSisatActivity(SisatModule $module, string $name, array $levels = ['low']): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => $name,
        'slug' => 'prueba-'.str($name)->slug(),
        'sisat_module_id' => $module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => $levels]],
    ]);
}

/**
 * A low risk company without employees and three modules:
 *
 * - Planificación: "Diagnóstico" done, "Mapa de procesos" pending and
 *   "Plan de altos riesgos" not applicable.
 * - Vigilancia: "Exámenes" done.
 * - Emergencias: only activities that do not apply, so it is left out.
 */
function createSisatScenario(): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);

    $planning = SisatModule::forceCreate(['name' => 'Planificación', 'slug' => 'prueba-planificacion']);
    $surveillance = SisatModule::forceCreate(['name' => 'Vigilancia', 'slug' => 'prueba-vigilancia']);
    $emergencies = SisatModule::forceCreate(['name' => 'Emergencias', 'slug' => 'prueba-emergencias']);

    $diagnosis = createSisatActivity($planning, 'Diagnóstico');
    createSisatActivity($planning, 'Mapa de procesos');
    createSisatActivity($planning, 'Plan de altos riesgos', ['high']);
    $exams = createSisatActivity($surveillance, 'Exámenes');
    createSisatActivity($emergencies, 'Simulacro', ['high']);

    foreach ([$diagnosis, $exams] as $activity) {
        SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => []]);
    }

    return $company;
}

test('guests are redirected to the login page', function () {
    $company = createSisatScenario();

    $this->get(route('sisat.show', $company))->assertRedirect(route('login'));
});

test('the sisat page shows the compliance of the company by module and activity', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();

    $this->get(route('sisat.show', $company))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->where('company.slug', 'acme')
            ->missing('compliance')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.progress', 66.7)
                ->where('compliance.summary', [
                    'modules' => 2,
                    'completedModules' => 1,
                    'activities' => 3,
                    'completed' => 2,
                    'inProgress' => 0,
                    'pending' => 1,
                    'notApplicable' => 1,
                ])
                ->has('compliance.modules', 2)
                ->where('compliance.modules.0.name', 'Planificación')
                ->where('compliance.modules.0.progress', 50)
                ->where('compliance.modules.0.status', 'in_progress')
                ->where('compliance.modules.0.notApplicable', 1)
                ->has('compliance.modules.0.activities', 2)
                ->where('compliance.modules.0.activities.0.name', 'Diagnóstico')
                ->where('compliance.modules.0.activities.0.progress', 100)
                ->where('compliance.modules.0.activities.0.status', 'completed')
                ->where('compliance.modules.0.activities.1.progress', 0)
                ->where('compliance.modules.0.activities.1.status', 'pending')
                ->where('compliance.modules.1.name', 'Vigilancia')
                ->where('compliance.modules.1.status', 'completed')
            )
        );
});

test('the guidance planning module page renders its data', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();
    $module = SisatModule::forceCreate(['name' => 'Orientación y planificación', 'slug' => 'guidance-planning']);

    $this->get(route('sisat.module', [$company, $module]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/guidance-planning')
            ->where('company.slug', 'acme')
            ->where('module.slug', 'guidance-planning')
            ->where('summary.total', 6)
            ->has('indicators', 4)
            ->has('activities', 6)
            ->has('milestones', 4)
        );
});

test('a module without its own page is not found', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();

    $this->get(route('sisat.module', [$company, 'prueba-vigilancia']))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('errors/not-found'));
});

test('an activity is not found under a module it does not belong to', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();

    $this->get(route('sisat.activity', [$company, 'prueba-vigilancia', 'prueba-diagnostico']))
        ->assertNotFound();
});

/**
 * The "prueba-resultados" module with the activities of the fixture classes
 * and one activity without classes.
 *
 * @return array{0: Company, 1: SisatModule}
 */
function createSisatResultScenario(): array
{
    require_once __DIR__.'/../Fixtures/SisatActivityClasses.php';

    $company = createSisatScenario();
    $module = SisatModule::forceCreate(['name' => 'Resultados', 'slug' => 'prueba-resultados']);

    createSisatActivity($module, 'Con servicio');
    createSisatActivity($module, 'Sin servicio');
    createSisatActivity($module, 'Sin reglas');

    return [$company, $module];
}

test('guests can not store the result of an activity', function () {
    [$company, $module] = createSisatResultScenario();

    $this->post(route('sisat.result', [$company, $module, 'prueba-con-servicio']), ['score' => 80])
        ->assertRedirect(route('login'));

    $this->assertDatabaseMissing('sisat_results', ['sisat_activity_id' => SisatActivity::findBySlug('prueba-con-servicio')->id]);
});

test('the result of an activity stores only its validated data', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    [$company, $module] = createSisatResultScenario();
    $activity = SisatActivity::findBySlug('prueba-con-servicio');

    $this->post(route('sisat.result', [$company, $module, $activity]), ['score' => 80, 'unvalidated' => 'x'])
        ->assertRedirect(route('sisat.activity', [$company, $module, $activity]));

    $result = SisatResult::query()->where('sisat_activity_id', $activity->id)->sole();
    expect($result->company_id)->toBe($company->id)
        ->and($result->data)->toBe(['score' => 80]);
});

test('the result of an activity is not stored when it fails the activity rules', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    [$company, $module] = createSisatResultScenario();

    $this->post(route('sisat.result', [$company, $module, 'prueba-con-servicio']), ['score' => 150])
        ->assertInvalid(['score']);

    $this->assertDatabaseMissing('sisat_results', ['sisat_activity_id' => SisatActivity::findBySlug('prueba-con-servicio')->id]);
});

test('the result of an activity is not found when the activity can not take it', function (string $moduleSlug, string $activitySlug) {
    $this->actingAs(User::factory()->superAdmin()->create());
    [$company] = createSisatResultScenario();

    $this->post(route('sisat.result', [$company, $moduleSlug, $activitySlug]), ['score' => 80])
        ->assertNotFound();

    $this->assertDatabaseMissing('sisat_results', ['sisat_activity_id' => SisatActivity::findBySlug($activitySlug)->id]);
})->with([
    'under a module it does not belong to' => ['prueba-planificacion', 'prueba-con-servicio'],
    'without rules' => ['prueba-resultados', 'prueba-sin-reglas'],
    'without a class that stores it' => ['prueba-resultados', 'prueba-sin-servicio'],
]);

test('the process mapping page lists the processes of the company with their map', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();
    $otherCompany = Company::forceCreate(['name' => 'Otra', 'slug' => 'otra', 'ruc' => '0000000000002', 'ciiu_id' => $company->ciiu_id]);
    $module = SisatModule::forceCreate(['name' => 'Orientación y planificación', 'slug' => 'guidance-planning']);
    $activity = createSisatActivity($module, 'Mapeo de procesos');
    $activity->forceFill(['slug' => 'process-mapping'])->save();
    $mapped = SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'name' => 'Mover producto',
        'process_map' => ['path' => 'guidance-planning/process-mapping/abc.pdf', 'filename' => 'mapa.pdf', 'sha256' => 'abc'],
    ]]);
    $pending = SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'name' => 'Despachar pedidos',
        'process_map' => null,
    ]]);
    SisatResult::forceCreate(['company_id' => $otherCompany->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'name' => 'Proceso de otra empresa',
        'process_map' => null,
    ]]);

    $response = $this->get(route('sisat.activity', [$company, $module, $activity]));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/guidance-planning/process-mapping')
            ->missing('pagination')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('pagination.meta.total', 2)
                ->has('pagination.links')
                ->where('pagination.data', [
                    ['id' => $mapped->id, 'name' => 'Mover producto', 'process_map' => ['filename' => 'mapa.pdf']],
                    ['id' => $pending->id, 'name' => 'Despachar pedidos', 'process_map' => null],
                ])
            )
        );
});

/**
 * The "process mapping" activity, with its real slugs so its rules and
 * service classes are resolved.
 */
function createProcessMappingActivity(): SisatActivity
{
    $module = SisatModule::forceCreate(['name' => 'Orientación y planificación', 'slug' => 'guidance-planning']);
    $activity = createSisatActivity($module, 'Mapeo de procesos');
    $activity->forceFill(['slug' => 'process-mapping'])->save();

    return $activity;
}

function createMappedProcess(Company $company, SisatActivity $activity, string $name): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'name' => $name,
        'process_map' => null,
    ]]);
}

test('a process of the company is deleted from the process mapping activity', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();
    $activity = createProcessMappingActivity();
    $process = createMappedProcess($company, $activity, 'Mover producto');
    $kept = createMappedProcess($company, $activity, 'Despachar pedidos');

    $this->post(route('sisat.result', [$company, 'guidance-planning', $activity]), [
        'step' => 'delete',
        'result' => ['id' => $process->id],
    ])->assertRedirect(route('sisat.activity', [$company, 'guidance-planning', $activity]));

    $this->assertModelMissing($process);
    $this->assertModelExists($kept);
});

test('a process of another company can not be changed from the process mapping activity', function (array $payload) {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();
    $otherCompany = Company::forceCreate(['name' => 'Otra', 'slug' => 'otra', 'ruc' => '0000000000002', 'ciiu_id' => $company->ciiu_id]);
    $activity = createProcessMappingActivity();
    $foreignProcess = createMappedProcess($otherCompany, $activity, 'Proceso de otra empresa');

    $this->post(route('sisat.result', [$company, 'guidance-planning', $activity]), [
        ...$payload,
        'result' => ['id' => $foreignProcess->id],
    ])->assertInvalid(['result.id']);

    expect($foreignProcess->fresh())
        ->not->toBeNull()
        ->data->toBe(['name' => 'Proceso de otra empresa', 'process_map' => null]);
})->with([
    'deleting it' => [['step' => 'delete']],
    'uploading its map' => fn () => ['step' => 'map', 'document' => UploadedFile::fake()->create('mapa.pdf', 10)],
]);

test('every seeded sisat module and activity has its page', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();
    $this->seed(SisatSeeder::class);
    $modules = SisatModule::query()->with('activities')->whereNotLike('slug', 'prueba-%')->get();

    expect($modules)->toHaveCount(10)
        ->and($modules->flatMap->activities)->toHaveCount(59);

    foreach ($modules as $module) {
        $this->get(route('sisat.module', [$company, $module]))->assertOk();

        foreach ($module->activities as $activity) {
            $this->get(route('sisat.activity', [$company, $module, $activity]))->assertOk();
        }
    }
});

test('the pages without their own data class get the company, the module and the activity', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createSisatScenario();
    $module = SisatModule::forceCreate(['name' => 'Análisis de información', 'slug' => 'information-analysis']);
    $activity = createSisatActivity($module, 'Línea base de peligros');
    $activity->forceFill(['slug' => 'work-hazard-baseline'])->save();

    $this->get(route('sisat.module', [$company, $module]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/information-analysis')
            ->where('company.slug', 'acme')
            ->where('module.slug', 'information-analysis')
            ->where('module.activities.0.slug', 'work-hazard-baseline')
        );

    $this->get(route('sisat.activity', [$company, $module, $activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/information-analysis/work-hazard-baseline')
            ->where('company.slug', 'acme')
            ->where('module.slug', 'information-analysis')
            ->where('activity.slug', 'work-hazard-baseline')
            ->where('activity.name', 'Línea base de peligros')
        );
});
