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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ActivityCalculator::flush();
    Storage::fake('local');
    Carbon::setTestNow('2026-06-15 10:00:00');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->module = SisatModule::forceCreate(['name' => 'Análisis', 'slug' => 'information-analysis']);
    [$this->employee] = array_map(fn (string $name, string $idCard) => Employee::forceCreate([
        'first_name' => $name, 'last_name' => 'Pérez', 'id_card' => $idCard, 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id,
    ]), ['Ana', 'Luis'], ['0102030405', '0102030406']);
});

afterEach(fn () => Carbon::setTestNow());

function analysisActivity(string $slug): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => test()->module->id,
        'responsable' => WorkStaff::PROFESSIONAL_MEDICAL,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
}

function postAnalysis(SisatActivity $activity, array $payload): TestResponse
{
    return test()->post(route('sisat.result', [test()->module, $activity]), $payload);
}

function analysisPage(SisatActivity $activity, Closure $deferred): void
{
    ActivityCalculator::flush();

    test()->get(route('sisat.activity', [test()->module, $activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component("sisat/modules/information-analysis/{$activity->slug}")
            ->loadDeferredProps($deferred));
}

test('a worker is registered with the fields of the activity', function (string $slug, array $fields, string $state, int $listed, float|int $progress) {
    $activity = analysisActivity($slug);

    postAnalysis($activity, [
        'employee' => ['id' => $this->employee->id], 'date' => '2026-06-10', 'state' => $state, 'fields' => $fields,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(SisatResult::sole()->data)->toMatchArray(['state' => $state, 'fields' => $fields]);

    analysisPage($activity, fn (Assert $reload) => $reload
        ->where('counts.all', $listed)
        ->where('workers.data.0.record.state', $state)
        ->where('workers.data.0.record.fields', $fields)
        ->where('progress', $progress));
})->with([
    // The whole payroll: one of the two workers complies.
    ['medical-psychological-evaluation', ['aptitud' => 'Apto', 'vence' => '2027-06-10'], 'certificado_vigente', 2, 0.5],
    ['periodic-medical-exam', ['programada' => '2026-06-01', 'ultima_evaluacion' => '2026-06-10'], 'realizada', 2, 0.5],
    // Only the registered workers.
    ['preemployment-medical-exam', ['fecha_de_inicio' => '2026-06-12', 'evaluado_el' => '2026-06-10'], 'antes_del_inicio', 1, 1],
    ['reintegration-medical-exam', ['dias_de_ausencia' => '30', 'fecha_de_retorno' => '2026-06-12'], 'evaluado_antes_del_retorno', 1, 1],
    ['exit-medical-exam', ['fecha_de_salida' => '2026-06-08', 'evaluacion' => 'Retiro ≤ 5 días'], 'en_plazo', 1, 1],
    ['vulnerable-groups-followup', ['condicion' => 'Embarazo', 'ultimo_seguimiento' => '2026-06-10'], 'con_plan_vigente', 1, 1],
]);

test('the fields of a worker are validated', function () {
    postAnalysis(analysisActivity('medical-psychological-evaluation'), [
        'employee' => ['id' => $this->employee->id], 'date' => '2026-06-10', 'state' => 'otro', 'fields' => ['aptitud' => 'Quizás', 'vence' => 'mañana'],
    ])->assertInvalid(['state', 'fields.aptitud', 'fields.vence']);

    expect(SisatResult::count())->toBe(0);
});

test('a program is scheduled and executed', function (string $slug) {
    $activity = analysisActivity($slug);

    postAnalysis($activity, ['step' => 'store', 'name' => 'Actividad', 'year' => 2026, 'month' => 5, 'invited' => 20])->assertRedirect()->assertSessionHasNoErrors();
    analysisPage($activity, fn (Assert $reload) => $reload->where('program.items.0.state', 'late')->where('progress', 0));

    postAnalysis($activity, ['step' => 'execute', 'result' => ['id' => SisatResult::sole()->id], 'date' => '2026-05-20', 'participants' => 15])->assertRedirect()->assertSessionHasNoErrors();
    analysisPage($activity, fn (Assert $reload) => $reload->where('program.items.0.state', 'done')->where('progress', 1));
})->with(['health-promotion-evaluation', 'specialized-epidemiological-monitoring']);

test('a report is completed and issued', function (string $slug) {
    $activity = analysisActivity($slug);
    $sections = array_keys(config('sisat_boards.'.str_replace('-', '_', $slug).'.sections'));

    postAnalysis($activity, ['step' => 'store', 'period' => '2026'])->assertRedirect()->assertSessionHasNoErrors();
    $result = ['id' => SisatResult::sole()->id];

    foreach ($sections as $section) {
        postAnalysis($activity, ['step' => 'section', 'result' => $result, 'section' => $section, 'checked' => true])->assertRedirect()->assertSessionHasNoErrors();
    }

    analysisPage($activity, fn (Assert $reload) => $reload->has('reports.0.sections', count($sections))->where('progress', 0));

    postAnalysis($activity, ['step' => 'issue', 'result' => $result, 'date' => '2026-06-15', 'to' => 'Gerencia'])->assertRedirect()->assertSessionHasNoErrors();
    analysisPage($activity, fn (Assert $reload) => $reload->where('reports.0.issued.to', 'Gerencia')->where('progress', 1));
})->with(['epidemiological-surveillance-analysis', 'epidemiological-findings-report']);

test('a reintegration case advances until its 6-month follow-up', function () {
    $activity = analysisActivity('work-reintegration-program');

    postAnalysis($activity, ['step' => 'store', 'type' => 'lesion_por_at', 'employee' => ['id' => $this->employee->id], 'date' => '2026-06-01'])->assertRedirect()->assertSessionHasNoErrors();

    foreach (['gestor_asignado', 'en_rehabilitacion', 'reinsertado'] as $stage) {
        postAnalysis($activity, ['step' => 'advance', 'result' => ['id' => SisatResult::sole()->id], 'from' => $stage, 'date' => '2026-06-10', 'details' => 'Detalle'])->assertRedirect()->assertSessionHasNoErrors();
    }

    analysisPage($activity, fn (Assert $reload) => $reload
        ->where('seguimiento_6_meses_cases.data.0.type_label', 'Lesión por AT')
        ->where('progress', 1));
});

test('a scheduled item is verified', function (string $slug, string $item) {
    $activity = analysisActivity($slug);

    postAnalysis($activity, ['step' => 'store', 'name' => 'Cocina', 'frequency' => '1', 'start' => '2026-05'])->assertRedirect()->assertSessionHasNoErrors();

    foreach (['2026-05', '2026-06'] as $month) {
        postAnalysis($activity, ['step' => 'verify', 'result' => ['id' => SisatResult::sole()->id], 'month' => $month, 'date' => "{$month}-10", 'outcome' => 'conforming'])->assertRedirect()->assertSessionHasNoErrors();
    }

    expect(config('sisat_boards.'.str_replace('-', '_', $slug).'.item'))->toBe($item);
    analysisPage($activity, fn (Assert $reload) => $reload
        ->where('schedule.totals', ['items' => 1, 'conforming' => 1, 'executed' => 2, 'due' => 2])
        ->where('progress', 1));
})->with([
    ['basic-services-inspection', 'Servicio'],
    ['risk-control-systems-followup', 'Sistema de control'],
]);
