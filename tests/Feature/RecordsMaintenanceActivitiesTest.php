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
use App\Modules\ActivityCalculator;
use App\Modules\ModuleChecker;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ActivityCalculator::flush();
    ModuleChecker::flush();
    Carbon::setTestNow('2026-06-15 10:00:00');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);
    $this->module = SisatModule::forceCreate(['name' => 'Registros', 'slug' => 'records-maintenance']);
    [$this->employee] = array_map(fn (string $name, string $idCard) => Employee::forceCreate([
        'first_name' => $name, 'last_name' => 'Pérez', 'id_card' => $idCard, 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id,
    ]), ['Ana', 'Luis'], ['0102030405', '0102030406']);
});

afterEach(fn () => Carbon::setTestNow());

function recordsActivity(string $slug, ?SisatModule $module = null): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => ($module ?? test()->module)->id,
        'responsable' => WorkStaff::PROFESSIONAL_MEDICAL,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
}

function postRecords(SisatActivity $activity, array $payload): TestResponse
{
    return test()->post(route('sisat.result', [test()->module, $activity]), $payload);
}

function createRecord(Company $company, SisatActivity $activity, array $data): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => $data]);
}

test('the items of a checklist are entered and completed in order', function (string $slug, array $steps) {
    $activity = recordsActivity($slug);

    foreach (['Uno', 'Dos'] as $name) {
        postRecords($activity, ['step' => 'store', 'name' => $name])->assertRedirect()->assertSessionHasNoErrors();
    }

    $item = SisatResult::oldest('id')->first();
    postRecords($activity, ['step' => 'toggle', 'result' => ['id' => $item->id], 'stage' => $steps[1], 'checked' => true])->assertInvalid(['stage']);

    foreach ($steps as $step) {
        postRecords($activity, ['step' => 'toggle', 'result' => ['id' => $item->id], 'stage' => $step, 'checked' => true])->assertRedirect()->assertSessionHasNoErrors();
    }

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component("sisat/modules/records-maintenance/{$slug}")
        ->where('items_are_entered', true)
        ->loadDeferredProps(fn (Assert $reload) => $reload->has('checklist.items', 2)->where('progress', 0.5)));
})->with([
    ['occupational-health-policies-records', ['drafted', 'approved', 'socialized', 'current']],
    ['health-care-records', ['worker_data', 'diagnosis', 'conduct', 'signed']],
    ['compliance-evidence-records', ['evidence_uploaded', 'current', 'signed', 'reviewed']],
]);

test('the exposure records follow the exposure groups', function () {
    $identification = recordsActivity('exposure-groups-identification', SisatModule::forceCreate(['name' => 'Análisis', 'slug' => 'information-analysis']));
    createRecord($this->company, $identification, ['item' => ['name' => 'Ruido'], 'status' => null, 'stages' => []]);
    $activity = recordsActivity('occupational-exposure-records');

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/records-maintenance/occupational-exposure-records')
        ->where('items_are_entered', false)
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('checklist.items.0.name', 'Ruido')));

    postRecords($activity, ['step' => 'toggle', 'result' => ['id' => $activity->results()->sole()->id], 'stage' => 'detected', 'checked' => true])
        ->assertRedirect()->assertSessionHasNoErrors();
});

test('the registers are compared with the cases identified in the investigations', function (string $slug, string $type, string $source, array $cases, int $identified) {
    $investigation = recordsActivity($source, SisatModule::forceCreate(['name' => 'Investigación', 'slug' => 'investigation']));
    $activity = recordsActivity($slug);

    foreach ($cases as $case) {
        createRecord($this->company, $investigation, $case);
        createRecord($this->otherCompany, $investigation, $case);
    }

    postRecords($activity, ['step' => 'store', 'type' => $type, 'employee' => ['id' => $this->employee->id], 'date' => '2026-06-01'])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component("sisat/modules/records-maintenance/{$slug}")
        ->has('stages', 3)
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('identified', $identified)
            ->where('totals', fn ($totals) => collect($totals)->first() === 1)
            ->etc()));
})->with([
    ['occupational-diseases-records', 'presunta_ep', 'occupational-disease-investigation', [['type' => 'dermatitis'], ['type' => 'tunel_carpiano']], 2],
    ['work-accidents-records', 'presunto_at', 'accident-investigation-procedure', [['work_incident' => 'accident_with_leave'], ['work_incident' => 'accident_without_leave'], ['work_incident' => 'incident']], 2],
]);

test('a register without its investigation activity has no identified cases', function () {
    $activity = recordsActivity('work-accidents-records');

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->where('identified', 0)->etc()));
});

test('the requests of the control entities do not belong to a worker', function () {
    $activity = recordsActivity('control-entities-records');

    postRecords($activity, ['step' => 'store', 'type' => 'iess', 'date' => '2026-06-01', 'employee' => ['id' => $this->employee->id]])->assertRedirect()->assertSessionHasNoErrors();
    expect(SisatResult::sole()->data)->toMatchArray(['type' => 'iess', 'employee' => null, 'status' => 'recibido']);

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/records-maintenance/control-entities-records')
        ->where('board.employee', false)
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('employees', [])
            ->where('recibido_cases.data.0.type_label', 'IESS')
            ->where('recibido_cases.data.0.employee', null)
            ->etc()));
});

test('a health record is complete only with its evaluations and exams', function () {
    $activity = recordsActivity('health-records-updating');
    $record = ['employee' => ['id' => $this->employee->id], 'date' => '2026-06-01', 'state' => 'completo', 'fields' => ['evaluaciones' => 'Completas', 'examenes' => 'Faltan']];

    postRecords($activity, $record)->assertInvalid(['state' => 'El expediente no puede estar completo si faltan evaluaciones o exámenes.']);
    postRecords($activity, [...$record, 'fields' => []])->assertInvalid([
        'fields.evaluaciones' => 'Indica el estado de las evaluaciones.',
        'fields.examenes' => 'Indica el estado de los exámenes.',
    ]);
    postRecords($activity, [...$record, 'state' => 'incompleto'])->assertRedirect()->assertSessionHasNoErrors();
    postRecords($activity, [...$record, 'fields' => ['evaluaciones' => 'Completas', 'examenes' => 'Completos']])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/records-maintenance/health-records-updating')
        ->where('board.confidential', true)
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('workers.meta.total', 2)
            ->where('workers.data.0.record.state', 'completo')
            ->where('workers.data.0.record.history_count', 1)
            ->where('progress', 0.5)
            ->etc()));
});

test('the module and its activities are shown on the sisat page', function () {
    recordsActivity('health-care-records');

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.modules.0.slug', 'records-maintenance')
                ->where('compliance.modules.0.activities.0.slug', 'health-care-records')
            )
        );
});
