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
    $this->module = SisatModule::forceCreate(['name' => 'Enfermedades profesionales', 'slug' => 'occupational-diseases']);
    $this->employee = Employee::forceCreate(['first_name' => 'Ana', 'last_name' => 'Pérez', 'id_card' => '0102030405', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id]);
    $this->foreigner = Employee::forceCreate(['first_name' => 'Luis', 'last_name' => 'Mora', 'id_card' => '0102030406', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->otherCompany->id]);
});

afterEach(fn () => Carbon::setTestNow());

function diseasesActivity(string $slug, ?SisatModule $module = null): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => ($module ?? test()->module)->id,
        'responsable' => WorkStaff::PROFESSIONAL_MEDICAL,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
}

function postDiseases(SisatActivity $activity, array $payload): TestResponse
{
    return test()->post(route('sisat.result', [test()->module, $activity]), $payload);
}

function createDiseaseCase(Company $company, SisatActivity $activity, Employee $employee, string $type, string $status): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'type' => $type, 'employee' => ['id' => $employee->id], 'date' => '2026-06-01', 'description' => 'Detalle',
        'status' => $status, 'stages' => [],
    ]]);
}

// Without suspected diseases there is nothing to investigate: the board complies (100 %).
test('each board of cases shows its configured types and stages', function (string $slug, string $item, array $stages) {
    $activity = diseasesActivity($slug);

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component("sisat/modules/occupational-diseases/{$slug}")
            ->where('board.item', $item)
            ->where('board.employee', true)
            ->has('board.types', 4)
            ->where('stages', fn ($props) => collect($props)->pluck('value')->all() === $stages)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('progress', fn ($progress) => (float) $progress === 1.0)
                ->where('totals', array_fill_keys($stages, 0))
                ->has('employees', 1)
                ->has("{$stages[0]}_cases.data", 0)
            )
        );
})->with([
    ['clinical-findings-analysis', 'Hallazgo', ['detectado', 'relacionado_con_exposicion', 'analizado', 'conducta_definida']],
    ['non-occupational-factors-exclusion', 'Caso sospechoso', ['abierto', 'factores_extralaborales_revisados', 'causalidad_concluida']],
    ['occupational-disease-investigation', 'Presunta EP', ['sospecha', 'investigada', 'reportada', 'calificada']],
]);

test('the cases are shown by stage with their cumulative totals', function () {
    $activity = diseasesActivity('occupational-disease-investigation');
    $suspected = createDiseaseCase($this->company, $activity, $this->employee, 'asma_ocupacional', 'sospecha');
    createDiseaseCase($this->company, $activity, $this->employee, 'dermatitis', 'reportada');
    createDiseaseCase($this->company, $activity, $this->employee, 'dermatitis', 'calificada');
    createDiseaseCase($this->company, $activity, $this->employee, 'retirado', 'calificada');
    createDiseaseCase($this->otherCompany, $activity, $this->foreigner, 'dermatitis', 'sospecha');

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('totals', ['sospecha' => 4, 'investigada' => 3, 'reportada' => 3, 'calificada' => 2])
            ->where('progress', 0.5)
            ->where('sospecha_cases.meta.total', 1)
            ->where('sospecha_cases.data.0.id', $suspected->id)
            ->where('sospecha_cases.data.0.type_label', 'Asma ocupacional')
            ->where('sospecha_cases.data.0.employee.full_name', 'Ana Pérez')
            ->where('calificada_cases.data.0.type_label', 'Sin tipo')
        ));
});

test('a case is registered and advances stage by stage until the last one', function () {
    $activity = diseasesActivity('non-occupational-factors-exclusion');

    postDiseases($activity, ['step' => 'store', 'type' => 'lumbalgia', 'employee' => ['id' => $this->employee->id], 'date' => '2026-06-01', 'description' => 'Dolor'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $case = SisatResult::sole();
    expect($case->data)->toMatchArray(['type' => 'lumbalgia', 'employee' => ['id' => $this->employee->id], 'status' => 'abierto']);

    $advance = ['step' => 'advance', 'result' => ['id' => $case->id], 'from' => 'abierto', 'date' => '2026-06-10', 'details' => 'Antecedentes revisados'];
    postDiseases($activity, [...$advance, 'document' => UploadedFile::fake()->createWithContent('informe.pdf', '%PDF-1.4 informe')])
        ->assertRedirect()->assertSessionHasNoErrors();
    postDiseases($activity, $advance)->assertInvalid(['from']);
    expect($case->fresh()->data['status'])->toBe('factores_extralaborales_revisados')
        ->and($case->fresh()->data['stages']['factores_extralaborales_revisados'])->toMatchArray(['date' => '2026-06-10', 'details' => 'Antecedentes revisados'])
        ->and($case->documents()->count())->toBe(1);

    postDiseases($activity, [...$advance, 'from' => 'factores_extralaborales_revisados'])->assertRedirect()->assertSessionHasNoErrors();
    postDiseases($activity, [...$advance, 'from' => 'causalidad_concluida'])->assertInvalid(['from']);
    expect($case->fresh()->data['status'])->toBe('causalidad_concluida');
});

test('the cases are validated', function () {
    $activity = diseasesActivity('clinical-findings-analysis');
    $foreign = createDiseaseCase($this->otherCompany, $activity, $this->foreigner, 'hipoacusia_inicial', 'detectado');
    $case = createDiseaseCase($this->company, $activity, $this->employee, 'hipoacusia_inicial', 'detectado');

    postDiseases($activity, ['step' => 'store', 'type' => 'otro', 'employee' => ['id' => $this->foreigner->id], 'date' => '2026-06-16'])
        ->assertInvalid(['type' => 'Selecciona el tipo.', 'employee.id' => 'El trabajador no pertenece a la empresa.', 'date']);
    postDiseases($activity, ['step' => 'advance', 'result' => ['id' => $foreign->id], 'from' => 'detectado', 'date' => '2026-06-10', 'details' => 'Detalle'])
        ->assertInvalid(['result.id']);
    postDiseases($activity, ['step' => 'advance', 'result' => ['id' => $case->id], 'from' => 'detectado', 'date' => '2026-05-31', 'details' => ''])
        ->assertInvalid(['date' => 'La fecha no puede ser anterior a la fecha del caso.', 'details']);
});

test('the diseases checklist follows the exposure groups of the company', function () {
    $analysis = SisatModule::forceCreate(['name' => 'Análisis', 'slug' => 'information-analysis']);
    $identification = diseasesActivity('exposure-groups-identification', $analysis);
    $activity = diseasesActivity('similar-exposure-groups-diseases');

    foreach ([[$this->company, 'Ruido'], [$this->otherCompany, 'Sílice']] as [$company, $name]) {
        SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $identification->id, 'data' => ['item' => ['name' => $name], 'status' => null, 'stages' => []]]);
    }

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/occupational-diseases/similar-exposure-groups-diseases')
        ->where('items_are_entered', false)
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('checklist.items', 1)
            ->where('checklist.items.0.name', 'Ruido')));

    $record = $activity->results()->sole();

    foreach (['etiological_agent', 'ilo_disease', 'exposed_documented', 'validated'] as $stage) {
        postDiseases($activity, ['step' => 'toggle', 'result' => ['id' => $record->id], 'stage' => $stage, 'checked' => true])->assertRedirect()->assertSessionHasNoErrors();
    }

    ActivityCalculator::flush();
    expect(ActivityCalculator::calculate($this->company, $activity))->toEqual(1);
});

test('the module and its activities are shown on the sisat page', function () {
    diseasesActivity('clinical-findings-analysis');

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.modules.0.slug', 'occupational-diseases')
                ->where('compliance.modules.0.activities.0.slug', 'clinical-findings-analysis')
            )
        );
});
