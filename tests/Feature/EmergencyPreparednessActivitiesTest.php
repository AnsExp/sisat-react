<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use App\Models\Workspace;
use App\Modules\ActivityCalculator;
use App\Modules\ModuleChecker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ActivityCalculator::flush();
    ModuleChecker::flush();
    Storage::fake('local');
    Carbon::setTestNow('2026-06-15 10:00:00');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);
    $this->module = SisatModule::forceCreate(['name' => 'Emergencias', 'slug' => 'emergency-preparedness']);
});

afterEach(fn () => Carbon::setTestNow());

function emergencyActivity(string $slug): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => test()->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
}

function postEmergency(SisatActivity $activity, array $payload): TestResponse
{
    return test()->post(route('sisat.result', [test()->module, $activity]), $payload);
}

function createScheduleItem(Company $company, SisatActivity $activity, string $name, int $frequency, string $start, array $verifications = []): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'system' => ['name' => $name, 'frequency' => $frequency, 'start' => $start],
        'verifications' => array_map(fn (string $outcome) => [
            'date' => '2026-01-10', 'outcome' => $outcome, 'findings' => null, 'document' => null,
            'at' => '2026-01-10T10:00:00+00:00', 'user_id' => null,
        ], $verifications),
    ]]);
}

test('a document without changes is shown as an empty draft', function (string $slug, int $contents) {
    $activity = emergencyActivity($slug);

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component("sisat/modules/emergency-preparedness/{$slug}")
            ->has('suggestions', 1)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('lifecycle.stage', 'draft')
                ->where('lifecycle.next', ['label' => 'Enviar a revisión', 'is_allowed' => true])
                ->has('lifecycle.contents', $contents)
                ->where('lifecycle.versions', [])
                ->where('progress', 0)
            )
        );

    expect(SisatResult::count())->toBe(0);
})->with([
    ['major-accident-risk-evaluation', 6],
    ['emergency-action-plan', 5],
]);

test('a document needs all its contents to be approved and loses the approval without one', function () {
    $activity = emergencyActivity('emergency-action-plan');
    $contents = array_keys(config('sisat_boards.emergency_action_plan.checklist'));

    postEmergency($activity, ['step' => 'advance', 'from' => 'draft'])->assertRedirect()->assertSessionHasNoErrors();
    postEmergency($activity, ['step' => 'advance', 'from' => 'draft'])->assertInvalid(['from']);
    postEmergency($activity, ['step' => 'advance', 'from' => 'review'])
        ->assertInvalid(['from' => 'Marca todos los contenidos mínimos antes de aprobar.']);

    foreach ($contents as $content) {
        postEmergency($activity, ['step' => 'check', 'content' => $content, 'checked' => true])->assertRedirect()->assertSessionHasNoErrors();
    }

    postEmergency($activity, ['step' => 'advance', 'from' => 'review'])->assertRedirect()->assertSessionHasNoErrors();
    postEmergency($activity, ['step' => 'advance', 'from' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
    postEmergency($activity, ['step' => 'advance', 'from' => 'current'])->assertInvalid(['from']);
    expect(SisatResult::sole()->data['stage'])->toBe('current');

    postEmergency($activity, ['step' => 'check', 'content' => $contents[0], 'checked' => false])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('lifecycle.stage', 'review')
            ->where('lifecycle.stages.2.reached_at', null)
            ->where('lifecycle.next', ['label' => 'Aprobar', 'is_allowed' => false])
            ->where('progress', 0.8)
        ));
});

test('the versions of a document are kept and shown newest first', function () {
    $activity = emergencyActivity('major-accident-risk-evaluation');

    foreach (['Primera', 'Segunda'] as $name) {
        postEmergency($activity, [
            'step' => 'version', 'name' => " {$name} ", 'notes' => "Cambios {$name}",
            'document' => UploadedFile::fake()->createWithContent("{$name}.pdf", "%PDF-1.4 {$name}"),
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('lifecycle.versions', 2)
            ->where('lifecycle.versions.0.number', 2)
            ->where('lifecycle.versions.0.name', 'Segunda')
            ->where('lifecycle.versions.0.document.filename', 'Segunda.pdf')
        ));

    expect(SisatResult::sole()->documents()->count())->toBe(2);
});

test('the document changes are validated', function () {
    $activity = emergencyActivity('emergency-action-plan');

    postEmergency($activity, ['step' => 'check', 'content' => 'otro', 'checked' => true])->assertInvalid(['content']);
    postEmergency($activity, ['step' => 'version', 'name' => ''])->assertInvalid(['name', 'document']);
    postEmergency($activity, ['step' => 'version', 'name' => 'Plan', 'document' => UploadedFile::fake()->create('plan.txt', 1, 'text/plain')])
        ->assertInvalid(['document' => 'El documento debe ser un PDF.']);
});

test('the schedule shows the state of each month and the executed verifications', function () {
    $activity = emergencyActivity('emergency-equipment-maintenance');
    // Due until today: January and April, with July still to come.
    createScheduleItem($this->company, $activity, 'Extintores', 3, '2026-01', ['2026-01' => 'conforming']);
    // June is the current month: it is pending, not late.
    createScheduleItem($this->company, $activity, 'DEA', 1, '2026-05', ['2026-05' => 'nonconforming']);
    createScheduleItem($this->otherCompany, $activity, 'Camillas', 1, '2026-01');

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/emergency-preparedness/emergency-equipment-maintenance')
            ->where('board.item', 'Equipo')
            ->where('board.frequencies.0', ['value' => '1', 'label' => 'Mensual'])
            ->where('current_month', '2026-06')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('schedule.items', 2)
                ->where('schedule.items.0.name', 'DEA')
                ->where('schedule.items.0.months.4.state', 'done')
                ->where('schedule.items.0.months.5.state', 'due')
                ->where('schedule.items.1.months.0.verification.outcome_label', 'Conforme')
                ->where('schedule.items.1.months.1.state', 'none')
                ->where('schedule.items.1.months.3.state', 'late')
                ->where('schedule.items.1.months.6.state', 'future')
                ->where('schedule.totals', ['items' => 2, 'conforming' => 1, 'executed' => 2, 'due' => 3])
                ->where('progress', 2 / 3)
            )
        );
});

test('an equipment is added once, verified, unverified and removed', function () {
    $activity = emergencyActivity('emergency-equipment-maintenance');

    postEmergency($activity, ['step' => 'store', 'name' => ' DEA ', 'frequency' => '1', 'start' => '2026-05'])->assertRedirect()->assertSessionHasNoErrors();
    postEmergency($activity, ['step' => 'store', 'name' => 'dea', 'frequency' => '1', 'start' => '2026-05'])
        ->assertInvalid(['name' => 'Este ítem ya está en el cronograma.']);
    $item = SisatResult::sole();
    expect($item->data['system'])->toBe(['name' => 'DEA', 'frequency' => 1, 'start' => '2026-05']);

    $verification = [
        'step' => 'verify', 'result' => ['id' => $item->id], 'month' => '2026-05', 'date' => '2026-06-02',
        'outcome' => 'nonconforming', 'findings' => 'Batería vencida',
    ];
    $file = fn () => UploadedFile::fake()->createWithContent('lista.pdf', '%PDF-1.4 lista');

    postEmergency($activity, [...$verification, 'document' => $file()])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->data['verifications']['2026-05'])->toMatchArray(['date' => '2026-06-02', 'findings' => 'Batería vencida'])
        ->and($item->documents()->count())->toBe(1);
    postEmergency($activity, $verification)->assertInvalid(['month' => 'La verificación de este mes ya fue registrada.']);

    // Once removed, the same evidence can be attached again.
    postEmergency($activity, ['step' => 'unverify', 'result' => ['id' => $item->id], 'month' => '2026-05'])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->data['verifications'])->toBe([])
        ->and($item->documents()->count())->toBe(0);
    postEmergency($activity, [...$verification, 'document' => $file()])->assertRedirect()->assertSessionHasNoErrors();

    postEmergency($activity, ['step' => 'delete', 'result' => ['id' => $item->id]])->assertRedirect()->assertSessionHasNoErrors();
    expect(SisatResult::count())->toBe(0);
});

test('a verification is validated against its month and its company', function () {
    $activity = emergencyActivity('emergency-equipment-maintenance');
    $item = createScheduleItem($this->company, $activity, 'DEA', 2, '2026-04');
    $foreign = createScheduleItem($this->otherCompany, $activity, 'DEA', 1, '2026-01');
    $verification = ['step' => 'verify', 'result' => ['id' => $item->id], 'month' => '2026-04', 'date' => '2026-04-10', 'outcome' => 'conforming'];

    postEmergency($activity, [...$verification, 'date' => '2026-03-31'])->assertInvalid(['date' => 'La fecha no puede ser anterior al mes programado.']);
    postEmergency($activity, [...$verification, 'date' => '2026-06-16'])->assertInvalid(['date']);
    postEmergency($activity, [...$verification, 'outcome' => 'nonconforming'])->assertInvalid(['findings']);
    postEmergency($activity, [...$verification, 'month' => 'abril'])->assertInvalid(['month']);
    postEmergency($activity, [...$verification, 'month' => '2026-05', 'date' => '2026-05-10'])
        ->assertInvalid(['month' => 'Este mes no tiene una verificación que se pueda registrar.']);
    postEmergency($activity, [...$verification, 'result' => ['id' => $foreign->id], 'month' => '2026-01'])->assertInvalid(['result.id']);

    expect($item->fresh()->data['verifications'])->toBe([]);
});

test('the contingency plans follow the workspaces of the company', function () {
    $activity = emergencyActivity('emergency-contingency-plans');
    Workspace::forceCreate(['name' => 'Planta', 'company_id' => $this->company->id]);
    Workspace::forceCreate(['name' => 'Bodega', 'company_id' => $this->company->id]);
    Workspace::forceCreate(['name' => 'Ajena', 'company_id' => $this->otherCompany->id]);
    $url = route('sisat.activity', [$this->module, $activity]);

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/emergency-preparedness/emergency-contingency-plans')
        ->where('items_are_entered', false)
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('checklist.items', 2)
            ->where('checklist.items.0.name', 'Bodega')
        ));

    foreach (['drafted', 'routes_signage', 'approved', 'current'] as $stage) {
        postEmergency($activity, ['step' => 'toggle', 'result' => ['id' => SisatResult::oldest('id')->first()->id], 'stage' => $stage, 'checked' => true])
            ->assertRedirect()->assertSessionHasNoErrors();
    }

    ActivityCalculator::flush();
    expect(ActivityCalculator::calculate($this->company, $activity))->toEqual(0.5);
});

test('the brigades are entered in the activity', function () {
    $activity = emergencyActivity('brigade-recruitment-training');

    postEmergency($activity, ['step' => 'store', 'name' => 'Evacuación'])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/emergency-preparedness/brigade-recruitment-training')
        ->where('items_are_entered', true)
        ->has('steps', 4)
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('checklist.items.0.name', 'Evacuación')));
});

test('the first response training is registered by worker', function () {
    $activity = emergencyActivity('first-response-training');
    $employee = Employee::forceCreate(['first_name' => 'Ana', 'last_name' => 'Pérez', 'id_card' => '0102030405', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id]);
    Employee::forceCreate(['first_name' => 'Luis', 'last_name' => 'Mora', 'id_card' => '0102030406', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id]);
    SisatResult::forceCreate(['company_id' => $this->company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'employee' => ['id' => $employee->id], 'date' => '2026-06-01', 'state' => 'entrenado',
        'fields' => ['primera_respuesta' => 'Entrenado', 'primeros_auxilios_psicologicos' => 'Entrenado'],
        'document' => null, 'at' => '2026-06-01T10:00:00+00:00', 'user_id' => null, 'history' => [],
    ]]);

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/emergency-preparedness/first-response-training')
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('workers.meta.total', 2)->where('progress', 0.5)->etc()));
});

test('the drills use the yearly program', function () {
    $activity = emergencyActivity('drills-execution');

    postEmergency($activity, ['step' => 'store', 'name' => 'Simulacro de sismo', 'year' => 2026, 'month' => 6, 'invited' => 40])->assertRedirect()->assertSessionHasNoErrors();
    postEmergency($activity, ['step' => 'execute', 'result' => ['id' => SisatResult::sole()->id], 'date' => '2026-06-14', 'participants' => 38])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/emergency-preparedness/drills-execution')
        ->where('board.participation', 'Evacuados / presentes')
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('progress', 1)->where('program.totals.participants', 38)->etc()));
});

test('the sisat page shows the progress of the module activities', function () {
    $activity = emergencyActivity('emergency-equipment-maintenance');
    createScheduleItem($this->company, $activity, 'DEA', 1, '2026-05', ['2026-05' => 'conforming']);

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.modules.0.slug', 'emergency-preparedness')
                ->where('compliance.modules.0.activities.0.slug', 'emergency-equipment-maintenance')
            )
        );
});
