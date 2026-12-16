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
    $this->module = SisatModule::forceCreate(['name' => 'Seguimiento', 'slug' => 'monitoring-evaluation']);
    $this->employee = Employee::forceCreate(['first_name' => 'Ana', 'last_name' => 'Pérez', 'id_card' => '0102030405', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id]);
});

afterEach(fn () => Carbon::setTestNow());

function monitoringActivity(string $slug, ?SisatModule $module = null, string $level = 'low'): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => ($module ?? test()->module)->id,
        'responsable' => WorkStaff::PROFESSIONAL_MEDICAL,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => [$level]]],
    ]);
}

function postMonitoring(SisatActivity $activity, array $payload): TestResponse
{
    return test()->post(route('sisat.result', [test()->module, $activity]), $payload);
}

function createReport(Company $company, SisatActivity $activity, string $period, array $sections = [], ?array $issued = null): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'period' => ['label' => $period],
        'sections' => array_fill_keys($sections, ['at' => '2026-06-01T10:00:00+00:00', 'user_id' => null]),
        'issued' => $issued,
    ]]);
}

test('the reports of the company are shown with their sections', function (string $slug, string $section) {
    $activity = monitoringActivity($slug);
    createReport($this->company, $activity, 'Primero', [$section], ['date' => '2026-06-01', 'to' => 'Gerencia', 'document' => null]);
    createReport($this->company, $activity, 'Segundo', [$section]);
    createReport($this->otherCompany, $activity, 'Ajeno');

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component("sisat/modules/monitoring-evaluation/{$slug}")
        ->has('suggestions')
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('reports', 2)
            ->where('reports.0.period', 'Segundo')
            ->where('reports.0.issued', null)
            ->has('reports.0.sections', 5)
            ->where('reports.0.sections.0', fn ($props) => $props['key'] === $section && $props['is_done'])
            ->where('reports.0.sections.1.is_done', false)
            ->where('reports.1.issued.to', 'Gerencia')
            ->where('progress', 0.5)
        ));
})->with([
    ['health-work-data-analysis', 'condiciones_de_trabajo_por_area'],
    ['trends-indicators-analysis', 'exposicion_a_riesgos_laborales'],
]);

test('a report is issued with all its sections and then no longer changes', function () {
    $activity = monitoringActivity('trends-indicators-analysis');
    $sections = array_keys(config('sisat_boards.trends_indicators_analysis.sections'));

    postMonitoring($activity, ['step' => 'store', 'period' => ' 2026 – semestre 1 '])->assertRedirect()->assertSessionHasNoErrors();
    postMonitoring($activity, ['step' => 'store', 'period' => '2026 – SEMESTRE 1'])->assertInvalid(['period' => 'Este período ya está en la lista.']);
    $report = SisatResult::sole();
    $issue = ['step' => 'issue', 'result' => ['id' => $report->id], 'date' => '2026-06-15', 'to' => 'Gerencia'];

    foreach ($sections as $section) {
        postMonitoring($activity, $issue)->assertInvalid(['result.id' => 'Completa todas las secciones antes de emitir el informe.']);
        postMonitoring($activity, ['step' => 'section', 'result' => ['id' => $report->id], 'section' => $section, 'checked' => true])->assertRedirect()->assertSessionHasNoErrors();
    }

    postMonitoring($activity, ['step' => 'section', 'result' => ['id' => $report->id], 'section' => $sections[0], 'checked' => false])->assertRedirect()->assertSessionHasNoErrors();
    expect($report->fresh()->data['sections'])->toHaveCount(4);
    postMonitoring($activity, ['step' => 'section', 'result' => ['id' => $report->id], 'section' => $sections[0], 'checked' => true])->assertRedirect()->assertSessionHasNoErrors();

    postMonitoring($activity, [...$issue, 'document' => UploadedFile::fake()->createWithContent('acta.pdf', '%PDF-1.4 acta')])->assertRedirect()->assertSessionHasNoErrors();
    expect($report->fresh()->data['issued'])->toMatchArray(['date' => '2026-06-15', 'to' => 'Gerencia'])
        ->and($report->documents()->count())->toBe(1);

    $issued = ['result.id' => 'El informe ya fue emitido y no se puede cambiar.'];
    postMonitoring($activity, $issue)->assertInvalid($issued);
    postMonitoring($activity, ['step' => 'section', 'result' => ['id' => $report->id], 'section' => $sections[0], 'checked' => false])->assertInvalid($issued);
    postMonitoring($activity, ['step' => 'delete', 'result' => ['id' => $report->id]])->assertInvalid($issued);
});

test('the reports are validated and removed only by their company', function () {
    $activity = monitoringActivity('health-work-data-analysis');
    $report = createReport($this->company, $activity, 'Informe 2026');
    $foreign = createReport($this->otherCompany, $activity, 'Informe 2026');

    postMonitoring($activity, ['step' => 'store', 'period' => ''])->assertInvalid(['period']);
    postMonitoring($activity, ['step' => 'section', 'result' => ['id' => $report->id], 'section' => 'otra', 'checked' => true])->assertInvalid(['section']);
    postMonitoring($activity, ['step' => 'issue', 'result' => ['id' => $report->id], 'date' => '2026-06-16', 'to' => ''])->assertInvalid(['date', 'to']);
    postMonitoring($activity, ['step' => 'delete', 'result' => ['id' => $foreign->id]])->assertInvalid(['result.id' => 'El informe no existe.']);
    postMonitoring($activity, ['step' => 'delete', 'result' => ['id' => $report->id]])->assertRedirect()->assertSessionHasNoErrors();

    expect(SisatResult::sole()->id)->toBe($foreign->id);
});

test('an improvement action has a responsible and is completed once verified', function () {
    $activity = monitoringActivity('quality-improvement-program');

    postMonitoring($activity, ['step' => 'store', 'type' => 'audit_finding', 'date' => '2026-06-01'])->assertInvalid(['employee.id']);
    postMonitoring($activity, ['step' => 'store', 'type' => 'audit_finding', 'employee' => ['id' => $this->employee->id], 'date' => '2026-06-01'])->assertRedirect()->assertSessionHasNoErrors();

    foreach (['identified', 'planned', 'executed'] as $stage) {
        postMonitoring($activity, ['step' => 'advance', 'result' => ['id' => SisatResult::sole()->id], 'from' => $stage, 'date' => '2026-06-10', 'details' => 'Detalle'])->assertRedirect()->assertSessionHasNoErrors();
    }

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/monitoring-evaluation/quality-improvement-program')
        ->where('board.employee_label', 'Responsable')
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('effectiveness_verified_cases.data.0.type_label', 'Hallazgo de auditoría')
            ->where('effectiveness_verified_cases.data.0.employee.full_name', 'Ana Pérez')
            ->where('progress', 1)
            ->etc()));
});

test('a need of a new service does not have an employee', function () {
    $activity = monitoringActivity('new-health-services-needs');

    postMonitoring($activity, ['step' => 'store', 'type' => 'nuevo_servicio', 'date' => '2026-06-01'])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/monitoring-evaluation/new-health-services-needs')
        ->where('board.employee', false)
        ->has('stages', 4)
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('identificada_cases.meta.total', 1)->etc()));
});

test('the research uses the yearly program', function () {
    $activity = monitoringActivity('occupational-epidemiological-research');

    postMonitoring($activity, ['step' => 'store', 'name' => 'Lumbalgia en bodega', 'year' => 2026, 'month' => 6, 'invited' => 30])->assertRedirect()->assertSessionHasNoErrors();
    postMonitoring($activity, ['step' => 'execute', 'result' => ['id' => SisatResult::sole()->id], 'date' => '2026-06-14', 'participants' => 25])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/monitoring-evaluation/occupational-epidemiological-research')
        ->where('board.participation', 'Participantes / muestra')
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('progress', 1)->etc()));
});

test('the audit lists only the components that apply to the company', function () {
    $activity = monitoringActivity('internal-audit-compliance');
    monitoringActivity('safety-plans', SisatModule::forceCreate(['name' => 'Acciones preventivas', 'slug' => 'preventive-actions']));
    monitoringActivity('drills-execution', SisatModule::forceCreate(['name' => 'Emergencias', 'slug' => 'emergency-preparedness']), 'high');

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/monitoring-evaluation/internal-audit-compliance')
        ->where('items_are_entered', false)
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('checklist.items', 2)
            ->where('checklist.items.0.name', 'Seguimiento')
            ->where('checklist.items.1.name', 'Acciones preventivas')));

    postMonitoring($activity, ['step' => 'toggle', 'result' => ['id' => SisatResult::oldest('id')->first()->id], 'stage' => 'literals_verified', 'checked' => true])
        ->assertRedirect()->assertSessionHasNoErrors();
});

test('the module and its activities are shown on the sisat page', function () {
    monitoringActivity('internal-audit-compliance');

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.modules.0.slug', 'monitoring-evaluation')
                ->where('compliance.modules.0.activities.0.slug', 'internal-audit-compliance')
            )
        );
});
