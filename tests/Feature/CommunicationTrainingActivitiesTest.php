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
    $this->module = SisatModule::forceCreate(['name' => 'Comunicación y capacitación', 'slug' => 'communication-training']);

    $this->ana = Employee::forceCreate(['first_name' => 'Ana', 'last_name' => 'Pérez', 'id_card' => '0102030405', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id]);
    $this->luis = Employee::forceCreate(['first_name' => 'Luis', 'last_name' => 'Mora', 'id_card' => '0102030406', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id]);
});

afterEach(fn () => Carbon::setTestNow());

function createCommunicationActivity(SisatModule $module, string $slug): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => $module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
}

test('the risk communication board lists the whole payroll with the state of each employee', function () {
    $activity = createCommunicationActivity($this->module, 'risk-communication-worker');
    SisatResult::forceCreate(['company_id' => $this->company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'employee' => ['id' => $this->ana->id], 'state' => 'informado', 'date' => '2026-06-01',
        'fields' => ['ficha_de_riesgos' => 'Firmada'], 'notes' => null, 'document' => null, 'history' => [],
    ]]);

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/communication-training/risk-communication-worker')
            ->where('board.action', 'Registrar comunicación')
            ->where('board.states.0.key', 'informado')
            ->where('board.fields.0.key', 'ficha_de_riesgos')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('counts', ['all' => 2, 'informado' => 1, 'none' => 1])
                ->where('workers.meta.total', 2)
                ->where('workers.data.0.employee.full_name', 'Ana Pérez')
                ->where('workers.data.0.record.state', 'informado')
                ->where('workers.data.0.record.fields.ficha_de_riesgos', 'Firmada')
                ->where('workers.data.1.record', null)
                ->where('progress', 0.5)
            )
        );

    $this->get(route('sisat.activity', [$this->module, $activity, 'filter' => 'none', 'search' => 'mora']))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('workers.meta.total', 1)
                ->where('workers.data.0.employee.full_name', 'Luis Mora')
            )
        );
});

test('registering an employee again keeps the previous record in its history', function () {
    $activity = createCommunicationActivity($this->module, 'risk-communication-worker');
    $url = route('sisat.result', [$this->module, $activity]);

    $this->post($url, [
        'employee' => ['id' => $this->ana->id], 'date' => '2026-06-01', 'state' => 'pendiente',
        'fields' => ['ficha_de_riesgos' => 'Pendiente'],
    ])->assertSessionHasNoErrors();

    $this->post($url, [
        'employee' => ['id' => $this->ana->id], 'date' => '2026-06-10', 'state' => 'informado',
        'fields' => ['ficha_de_riesgos' => 'Firmada', 'resultados_entregados' => 'Sí'],
        'document' => UploadedFile::fake()->create('ficha.pdf', 10, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $record = SisatResult::sole();

    expect($record->data)
        ->state->toBe('informado')
        ->fields->toBe(['ficha_de_riesgos' => 'Firmada', 'resultados_entregados' => 'Sí'])
        ->and($record->data['history'])->toHaveCount(1)
        ->and($record->data['history'][0]['state'])->toBe('pendiente')
        ->and($record->documents()->sole()->filename)->toBe('ficha.pdf');
});

test('the record of an employee follows the configuration of the board', function (array $payload, string $field) {
    $activity = createCommunicationActivity($this->module, 'risk-communication-worker');
    $foreign = Employee::forceCreate(['first_name' => 'Eva', 'last_name' => 'Sol', 'id_card' => '0999999999', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->otherCompany->id]);

    $this->post(route('sisat.result', [$this->module, $activity]), [
        'employee' => ['id' => $this->ana->id], 'date' => '2026-06-01', 'state' => 'informado',
        ...$payload,
        ...(isset($payload['employee']) ? ['employee' => ['id' => $foreign->id]] : []),
    ])->assertInvalid([$field]);

    expect(SisatResult::count())->toBe(0);
})->with([
    'unknown state' => [['state' => 'aprobado'], 'state'],
    'option not in the field' => [['fields' => ['ficha_de_riesgos' => 'Perdida']], 'fields.ficha_de_riesgos'],
    'employee of another company' => [['employee' => true], 'employee.id'],
]);

test('the training program shows the activities of the year with their state and totals', function () {
    $activity = createCommunicationActivity($this->module, 'health-safety-training');
    $program = fn (string $name, int $year, int $month, ?array $execution = null) => SisatResult::forceCreate([
        'company_id' => $this->company->id, 'sisat_activity_id' => $activity->id,
        'data' => ['activity' => ['name' => $name], 'year' => $year, 'month' => $month, 'invited' => 10, 'execution' => $execution],
    ]);
    $program('Uso de EPP', 2026, 3, ['date' => '2026-03-10', 'participants' => 8, 'invited' => 10, 'document' => null, 'modality' => 'external', 'evaluated' => 8, 'approved' => 6]);
    $program('Sin datos de eficacia', 2026, 4, ['date' => '2026-04-10', 'participants' => 5, 'invited' => 10, 'document' => null]);
    $program('Inducción', 2026, 1);
    $program('Orden y limpieza', 2026, 11);
    $program('Del año pasado', 2025, 5);

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/communication-training/health-safety-training')
            ->where('year', 2026)
            ->where('board.participation', 'Capacitados / convocados')
            ->where('board.training', true)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('program.items', 4)
                ->where('program.items.0.name', 'Inducción')
                ->where('program.items.0.state', 'late')
                ->where('program.items.1.state', 'done')
                ->where('program.items.1.execution.modality_label', 'Externa')
                ->where('program.items.2.execution.modality_label', null)
                ->where('program.items.2.execution.evaluated', null)
                ->where('program.items.3.state', 'planned')
                ->where('program.totals', ['executed' => 2, 'due' => 3, 'participants' => 13, 'invited' => 20, 'evaluated' => 8, 'approved' => 6])
                ->where('progress', fn ($progress) => round($progress, 4) === 0.6667)
            )
        );
});

test('an activity is programmed, executed once and removed', function () {
    $activity = createCommunicationActivity($this->module, 'health-safety-training');
    $url = route('sisat.result', [$this->module, $activity]);

    $this->post($url, ['step' => 'store', 'name' => 'Riesgo eléctrico', 'year' => 2026, 'month' => 7, 'invited' => 12])
        ->assertSessionHasNoErrors();
    $item = SisatResult::sole();

    $execution = ['step' => 'execute', 'result' => ['id' => $item->id], 'date' => '2026-06-14', 'participants' => 11, 'modality' => 'internal', 'evaluated' => 10, 'approved' => 9];
    $this->post($url, $execution)->assertSessionHasNoErrors();
    $this->post($url, $execution)->assertInvalid(['result.id' => 'La actividad ya tiene su ejecución registrada.']);

    expect($item->fresh()->data['execution'])->toMatchArray(['date' => '2026-06-14', 'participants' => 11, 'invited' => 12, 'modality' => 'internal', 'evaluated' => 10, 'approved' => 9]);

    $this->post($url, ['step' => 'delete', 'result' => ['id' => $item->id]])->assertSessionHasNoErrors();
    $this->assertModelMissing($item);
});

test('the execution of a training needs a consistent evaluation', function (array $payload, string $field) {
    $activity = createCommunicationActivity($this->module, 'health-safety-training');
    $item = SisatResult::forceCreate(['company_id' => $this->company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'activity' => ['name' => 'Uso de EPP'], 'year' => 2026, 'month' => 6, 'invited' => 10, 'execution' => null,
    ]]);

    $this->post(route('sisat.result', [$this->module, $activity]), [
        'step' => 'execute', 'result' => ['id' => $item->id], 'date' => '2026-06-14',
        'participants' => 8, 'modality' => 'internal', 'evaluated' => 8, 'approved' => 8,
        ...$payload,
    ])->assertInvalid([$field]);

    expect($item->fresh()->data['execution'])->toBeNull();
})->with([
    'without modality' => [['modality' => null], 'modality'],
    'unknown modality' => [['modality' => 'mixta'], 'modality'],
    'more evaluated than participants' => [['evaluated' => 9], 'evaluated'],
    'more approved than evaluated' => [['evaluated' => 5, 'approved' => 6], 'approved'],
]);

test('the sisat page shows the real progress of the activities of the module that apply to the company', function () {
    $communication = createCommunicationActivity($this->module, 'risk-communication-worker');
    $training = createCommunicationActivity($this->module, 'health-safety-training');
    $training->forceFill(['rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['high']]]])->save();
    SisatResult::forceCreate(['company_id' => $this->company->id, 'sisat_activity_id' => $communication->id, 'data' => [
        'employee' => ['id' => $this->ana->id], 'state' => 'informado',
    ]]);

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.modules.0.slug', 'communication-training')
                ->where('compliance.modules.0.progress', fn ($progress) => (float) $progress === 50.0)
                ->where('compliance.modules.0.status', 'in_progress')
                ->where('compliance.modules.0.notApplicable', 1)
                ->has('compliance.modules.0.activities', 1)
                ->where('compliance.modules.0.activities.0.slug', 'risk-communication-worker')
            )
        );
});
