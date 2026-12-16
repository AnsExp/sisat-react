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
        'name' => 'Planificación de la gestión',
        'slug' => 'management-planning',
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
 * A change of the board in the given stage.
 */
function createManagementChange(Company $company, SisatActivity $activity, Employee $employee, string $status = 'requested'): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'type' => 'new_machine',
        'employee' => ['id' => $employee->id],
        'date' => '2026-12-01',
        'description' => 'Prensa hidráulica',
        'status' => $status,
        'stages' => ['requested' => ['at' => '2026-12-01T10:00:00+00:00', 'user_id' => null]],
    ]]);
}

test('the board shows the changes by stage and the authorized ones as progress', function () {
    $requested = createManagementChange($this->company, $this->activity, $this->employee);
    createManagementChange($this->company, $this->activity, $this->employee, 'authorized');
    createManagementChange($this->otherCompany, $this->activity, $this->employee);

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/guidance-planning/management-planning')
            ->has('stages', 4)
            ->has('board.types', 6)
            ->where('board.employee_label', 'Solicitante')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('totals', ['requested' => 2, 'evaluated' => 1, 'measures_defined' => 1, 'authorized' => 1])
                ->where('requested_cases.meta.total', 1)
                ->where('requested_cases.data.0.id', $requested->id)
                ->where('requested_cases.data.0.type_label', 'Nueva máquina')
                ->where('requested_cases.data.0.employee.full_name', 'Ana Pérez')
                ->where('authorized_cases.meta.total', 1)
                ->where('progress', 0.5)
            )
        );
});

test('a change is registered as requested', function (string $type) {
    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'store',
        'type' => $type,
        'employee' => ['id' => $this->employee->id],
        'date' => '2026-12-01',
        'description' => 'Apertura de bodega',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $change = SisatResult::sole();

    expect($change->company_id)->toBe($this->company->id)
        ->and($change->data)->toMatchArray([
            'type' => $type,
            'employee' => ['id' => $this->employee->id],
            'status' => 'requested',
        ])
        ->and($change->data['stages']['requested']['user_id'])->toBe(auth()->id());
})->with(['new_activity', 'new_machine', 'new_work_method', 'new_service', 'addition_of_personnel', 'new_substance']);

test('a change needs a valid type and a requester', function () {
    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'store',
        'type' => 'other',
        'date' => '2026-12-01',
    ])->assertInvalid([
        'type' => 'Selecciona el tipo de cambio.',
        'employee.id' => 'Selecciona el solicitante.',
    ]);

    expect(SisatResult::count())->toBe(0);
});

test('a change goes through every stage until it is authorized', function () {
    $change = createManagementChange($this->company, $this->activity, $this->employee);

    foreach (['requested' => 'evaluated', 'evaluated' => 'measures_defined', 'measures_defined' => 'authorized'] as $from => $to) {
        $this->post(route('sisat.result', [$this->module, $this->activity]), [
            'step' => 'advance',
            'result' => ['id' => $change->id],
            'from' => $from,
            'date' => '2026-12-05',
            'details' => "Detalle {$to}",
            'document' => UploadedFile::fake()->createWithContent("{$to}.pdf", "%PDF-1.4 {$to}"),
        ])->assertSessionHasNoErrors()->assertRedirect();

        expect($change->fresh()->data['status'])->toBe($to)
            ->and($change->fresh()->data['stages'][$to]['details'])->toBe("Detalle {$to}");
    }

    expect($change->documents()->count())->toBe(3);

    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'advance',
        'result' => ['id' => $change->id],
        'from' => 'authorized',
        'date' => '2026-12-05',
        'details' => 'Detalle',
    ])->assertInvalid(['from']);
});

test('a change of another company can not be advanced', function () {
    $foreignChange = createManagementChange($this->otherCompany, $this->activity, $this->employee);

    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'advance',
        'result' => ['id' => $foreignChange->id],
        'from' => 'requested',
        'date' => '2026-12-05',
        'details' => 'Detalle',
    ])->assertInvalid(['result.id']);

    expect($foreignChange->fresh()->data['status'])->toBe('requested');
});
