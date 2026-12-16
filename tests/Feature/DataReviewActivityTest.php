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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ActivityCalculator::flush();
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);

    $this->module = SisatModule::forceCreate(['name' => 'Orientación y planificación', 'slug' => 'guidance-planning']);
    $this->activity = SisatActivity::forceCreate([
        'name' => 'Revisión de datos',
        'slug' => 'data-review',
        'sisat_module_id' => $this->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);

    $this->employee = Employee::forceCreate([
        'first_name' => 'Ana',
        'last_name' => 'Pérez',
        'id_card' => '0102030405',
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
        'company_id' => $this->company->id,
    ]);
});

/**
 * A case of the board in the given stage.
 */
function createWorkIncident(Company $company, SisatActivity $activity, Employee $employee, string $status = 'registered', string $date = '2026-12-01'): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'work_incident' => 'work_accident',
        'employee' => ['id' => $employee->id],
        'date' => $date,
        'description' => null,
        'status' => $status,
        'stages' => ['registered' => ['at' => '2026-12-01T10:00:00+00:00', 'user_id' => null]],
    ]]);
}

test('the board shows each case in the column of its stage with the cumulative totals', function () {
    $registered = createWorkIncident($this->company, $this->activity, $this->employee);
    createWorkIncident($this->company, $this->activity, $this->employee, 'analyzed');
    createWorkIncident($this->otherCompany, $this->activity, $this->employee);

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/guidance-planning/data-review')
            ->has('stages', 3)
            ->where('stages.1.label', 'Clasificado')
            ->missing('registered_cases')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('totals', ['registered' => 2, 'classified' => 1, 'analyzed' => 1])
                ->where('registered_cases.meta.total', 1)
                ->where('registered_cases.data.0.id', $registered->id)
                ->where('registered_cases.data.0.work_incident_label', 'Accidente relacionado con el trabajo')
                ->where('registered_cases.data.0.employee.full_name', 'Ana Pérez')
                ->where('registered_cases.data.0.stages.classified', null)
                ->where('classified_cases.meta.total', 0)
                ->where('analyzed_cases.meta.total', 1)
                ->where('employees', [['id' => $this->employee->id, 'full_name' => 'Ana Pérez']])
                ->where('progress', 0.5)
            )
        );
});

test('a new case is registered in the first stage', function () {
    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'store',
        'work_incident' => 'occupational_disease',
        'employee' => ['id' => $this->employee->id],
        'date' => '2026-12-01',
        'description' => 'Dolor lumbar',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $case = SisatResult::sole();

    expect($case->company_id)->toBe($this->company->id)
        ->and($case->data)->toMatchArray([
            'work_incident' => 'occupational_disease',
            'employee' => ['id' => $this->employee->id],
            'date' => '2026-12-01',
            'description' => 'Dolor lumbar',
            'status' => 'registered',
        ])
        ->and($case->data['stages']['registered']['user_id'])->toBe(auth()->id());
});

test('a case can not be registered for an employee of another company', function () {
    $foreignEmployee = Employee::forceCreate([
        'first_name' => 'Luis',
        'last_name' => 'Mora',
        'id_card' => '0999999999',
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
        'company_id' => $this->otherCompany->id,
    ]);

    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'store',
        'work_incident' => 'incident',
        'employee' => ['id' => $foreignEmployee->id],
        'date' => '2026-12-01',
    ])->assertInvalid(['employee.id' => 'El trabajador no pertenece a la empresa.']);

    expect(SisatResult::count())->toBe(0);
});

test('a case advances to its next stage with its details and evidence', function () {
    $case = createWorkIncident($this->company, $this->activity, $this->employee);

    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'advance',
        'result' => ['id' => $case->id],
        'from' => 'registered',
        'date' => '2026-12-05',
        'details' => 'Caída al mismo nivel',
        'document' => UploadedFile::fake()->create('evidencia.pdf', 10, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $data = $case->fresh()->data;

    expect($data['status'])->toBe('classified')
        ->and($data['stages']['registered'])->toBe(['at' => '2026-12-01T10:00:00+00:00', 'user_id' => null])
        ->and($data['stages']['classified'])->toMatchArray(['date' => '2026-12-05', 'details' => 'Caída al mismo nivel'])
        ->and($data['stages']['classified']['document']['filename'])->toBe('evidencia.pdf')
        ->and($case->documents()->sole()->filename)->toBe('evidencia.pdf');
});

test('a case does not advance when it is no longer in the stage the form was opened in', function (string $status, string $from) {
    $case = createWorkIncident($this->company, $this->activity, $this->employee, $status);

    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'advance',
        'result' => ['id' => $case->id],
        'from' => $from,
        'date' => '2026-12-05',
        'details' => 'Detalle',
    ])->assertInvalid(['from']);

    expect($case->fresh()->data['status'])->toBe($status);
})->with([
    'moved by someone else' => ['classified', 'registered'],
    'already in the last stage' => ['analyzed', 'analyzed'],
]);

test('the date of a stage can not be before the date of the case', function () {
    $case = createWorkIncident($this->company, $this->activity, $this->employee, date: '2026-12-01');

    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'advance',
        'result' => ['id' => $case->id],
        'from' => 'registered',
        'date' => '2026-11-30',
        'details' => 'Detalle',
    ])->assertInvalid(['date' => 'La fecha no puede ser anterior a la fecha del suceso.']);
});

test('a case of another company can not be advanced', function () {
    $foreignCase = createWorkIncident($this->otherCompany, $this->activity, $this->employee);

    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'advance',
        'result' => ['id' => $foreignCase->id],
        'from' => 'registered',
        'date' => '2026-12-05',
        'details' => 'Detalle',
    ])->assertInvalid(['result.id']);

    expect($foreignCase->fresh()->data['status'])->toBe('registered');
});
