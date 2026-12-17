<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Holiday;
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
    $this->module = SisatModule::forceCreate(['name' => 'Accidentes de trabajo', 'slug' => 'workplace-accidents']);
    $this->activity = SisatActivity::forceCreate([
        'name' => 'Investigación de accidentes',
        'slug' => 'accident-investigation-procedure',
        'sisat_module_id' => $this->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
    $this->employee = Employee::forceCreate(['first_name' => 'Ana', 'last_name' => 'Pérez', 'id_card' => '0102030405', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id]);
});

afterEach(fn () => Carbon::setTestNow());

function createAccidentCase(Company $company, SisatActivity $activity, Employee $employee, string $type, string $date, string $status = 'registered', ?string $noticeDate = null): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'work_incident' => $type,
        'employee' => ['id' => $employee->id],
        'date' => $date,
        'description' => null,
        'status' => $status,
        'stages' => array_filter([
            'registered' => ['at' => "{$date}T10:00:00+00:00", 'user_id' => null],
            'social_security' => $noticeDate ? ['at' => "{$noticeDate}T10:00:00+00:00", 'user_id' => null, 'date' => $noticeDate, 'details' => 'Aviso', 'document' => null] : null,
        ]),
    ]]);
}

test('the board shows the accidents by stage and the notices presented on time', function () {
    // Ten working days from Monday 2026-06-01 end on Monday 2026-06-15: today is still in time.
    $pending = createAccidentCase($this->company, $this->activity, $this->employee, 'accident_with_leave', '2026-06-01');
    createAccidentCase($this->company, $this->activity, $this->employee, 'accident_with_leave', '2026-05-04', 'social_security', '2026-05-18');
    createAccidentCase($this->company, $this->activity, $this->employee, 'accident_without_leave', '2026-05-04', 'investigated', '2026-05-19');
    createAccidentCase($this->company, $this->activity, $this->employee, 'incident', '2026-01-05', 'closed_actions', '2026-01-06');
    createAccidentCase($this->otherCompany, $this->activity, $this->employee, 'accident_with_leave', '2026-01-05');

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/workplace-accidents/accident-investigation-procedure')
            ->has('stages', 4)
            ->where('stages.3.plural_label', 'Con acciones cerradas')
            ->where('work_incident_types.0', ['value' => 'accident_with_leave', 'label' => 'Accidente con baja'])
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('totals', ['registered' => 4, 'social_security' => 3, 'investigated' => 2, 'closed_actions' => 1])
                ->where('registered_cases.meta.total', 1)
                ->where('registered_cases.data.0.id', $pending->id)
                ->where('registered_cases.data.0.work_incident_label', 'Accidente con baja')
                ->where('registered_cases.data.0.pending_notice', ['due' => '2026-06-15', 'is_overdue' => false])
                ->where('social_security_cases.data.0.pending_notice', null)
                ->where('notices', ['on_time' => 1, 'due' => 2, 'overdue' => 0])
                ->where('progress', 0.25)
            )
        );
});

test('an accident without notice is overdue once the legal term expires, but not an incident', function () {
    createAccidentCase($this->company, $this->activity, $this->employee, 'incident', '2026-05-29');
    createAccidentCase($this->company, $this->activity, $this->employee, 'accident_without_leave', '2026-05-29');

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('registered_cases.data.0.pending_notice', ['due' => '2026-06-12', 'is_overdue' => true])
                ->where('registered_cases.data.1.pending_notice', null)
                ->where('notices', ['on_time' => 0, 'due' => 1, 'overdue' => 1])
            )
        );
});

test('an accident goes through every stage until its actions are closed', function () {
    $url = route('sisat.result', [$this->module, $this->activity]);

    $this->post($url, [
        'step' => 'store', 'work_incident' => 'accident_with_leave', 'employee' => ['id' => $this->employee->id], 'date' => '2026-06-01',
    ])->assertRedirect()->assertSessionHasNoErrors();
    $case = SisatResult::sole();

    foreach (['registered' => 'social_security', 'social_security' => 'investigated', 'investigated' => 'closed_actions'] as $from => $to) {
        $this->post($url, [
            'step' => 'advance', 'result' => ['id' => $case->id], 'from' => $from, 'date' => '2026-06-10', 'details' => "Detalle {$to}",
            'document' => UploadedFile::fake()->createWithContent("{$to}.pdf", "%PDF-1.4 {$to}"),
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($case->fresh()->data['status'])->toBe($to);
    }

    $this->post($url, ['step' => 'advance', 'result' => ['id' => $case->id], 'from' => 'closed_actions', 'date' => '2026-06-10', 'details' => 'Detalle'])
        ->assertInvalid(['from']);

    expect($case->documents()->count())->toBe(3);
});

test('a type of the data review board is not valid for an accident', function () {
    $this->post(route('sisat.result', [$this->module, $this->activity]), [
        'step' => 'store', 'work_incident' => 'occupational_disease', 'employee' => ['id' => $this->employee->id], 'date' => '2026-06-01',
    ])->assertInvalid(['work_incident']);

    expect(SisatResult::count())->toBe(0);
});

test('the sisat page shows the progress of the accidents module', function () {
    createAccidentCase($this->company, $this->activity, $this->employee, 'incident', '2026-06-01', 'closed_actions');

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.modules.0.slug', 'workplace-accidents')
                ->where('compliance.modules.0.status', 'completed')
                ->has('compliance.modules.0.activities', 1)
            )
        );
});

test('an accident is closed early with a reason, stops advancing and is reopened keeping its history', function () {
    $url = route('sisat.result', [$this->module, $this->activity]);
    $case = createAccidentCase($this->company, $this->activity, $this->employee, 'incident', '2026-06-01');

    $this->post($url, [
        'step' => 'close', 'result' => ['id' => $case->id], 'reason' => 'not_applicable', 'date' => '2026-06-10', 'details' => 'Incidente sin lesión',
        'document' => UploadedFile::fake()->createWithContent('cierre.pdf', '%PDF-1.4 cierre'),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $closure = $case->fresh()->data['closure'];
    expect($closure)->toMatchArray(['reason' => 'not_applicable', 'date' => '2026-06-10', 'details' => 'Incidente sin lesión'])
        ->and($closure['document']['filename'])->toBe('cierre.pdf')
        ->and($case->fresh()->data['status'])->toBe('registered');

    $this->post($url, ['step' => 'advance', 'result' => ['id' => $case->id], 'from' => 'registered', 'date' => '2026-06-10', 'details' => 'Detalle'])
        ->assertInvalid(['from']);
    $this->post($url, ['step' => 'close', 'result' => ['id' => $case->id], 'reason' => 'erroneous', 'date' => '2026-06-10', 'details' => 'Otra vez'])
        ->assertInvalid(['result.id']);

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('closure_reasons.1', ['value' => 'iess_qualified', 'label' => 'Calificado por el IESS', 'description' => 'El IESS resolvió el caso. Requiere el aviso presentado.'])
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('registered_cases.data.0.is_closed', true)
                ->where('registered_cases.data.0.closure.reason_label', 'No aplica')
                ->where('registered_cases.data.0.reopenings', 0)
                ->where('progress', 1)
            )
        );

    $this->post($url, ['step' => 'reopen', 'result' => ['id' => $case->id], 'details' => 'Hubo lesión'])
        ->assertRedirect()->assertSessionHasNoErrors();

    $data = $case->fresh()->data;
    expect($data)->not->toHaveKey('closure')
        ->and($data['closure_history'])->toHaveCount(1)
        ->and($data['closure_history'][0])->toMatchArray(['reason' => 'not_applicable', 'details' => 'Incidente sin lesión'])
        ->and($data['closure_history'][0]['reopened']['details'])->toBe('Hubo lesión');

    $this->post($url, ['step' => 'reopen', 'result' => ['id' => $case->id], 'details' => 'Otra vez'])
        ->assertInvalid(['result.id']);
    $this->post($url, ['step' => 'advance', 'result' => ['id' => $case->id], 'from' => 'registered', 'date' => '2026-06-10', 'details' => 'Aviso'])
        ->assertSessionHasNoErrors();
});

test('a case closed by its corrective actions is not closed again nor reopened', function () {
    $url = route('sisat.result', [$this->module, $this->activity]);
    $case = createAccidentCase($this->company, $this->activity, $this->employee, 'incident', '2026-06-01', 'closed_actions', '2026-06-02');

    $this->post($url, ['step' => 'close', 'result' => ['id' => $case->id], 'reason' => 'erroneous', 'date' => '2026-06-10', 'details' => 'Error'])
        ->assertInvalid(['result.id']);
    $this->post($url, ['step' => 'reopen', 'result' => ['id' => $case->id], 'details' => 'Reabrir'])
        ->assertInvalid(['result.id']);
});

test('an accident is closed as qualified by the iess only once its notice was presented', function () {
    $url = route('sisat.result', [$this->module, $this->activity]);
    $notNotified = createAccidentCase($this->company, $this->activity, $this->employee, 'accident_with_leave', '2026-06-01');
    $notified = createAccidentCase($this->company, $this->activity, $this->employee, 'accident_with_leave', '2026-06-01', 'social_security', '2026-06-05');

    $this->post($url, ['step' => 'close', 'result' => ['id' => $notNotified->id], 'reason' => 'iess_qualified', 'date' => '2026-06-10', 'details' => 'Resuelto'])
        ->assertInvalid(['reason' => 'primero registra el aviso']);
    $this->post($url, ['step' => 'close', 'result' => ['id' => $notified->id], 'reason' => 'iess_qualified', 'date' => '2026-06-10', 'details' => 'Resuelto'])
        ->assertSessionHasNoErrors();

    expect($notified->fresh()->data['closure']['reason'])->toBe('iess_qualified');
});

test('closing validates the reason, the date and the case of another company', function () {
    $url = route('sisat.result', [$this->module, $this->activity]);
    $case = createAccidentCase($this->company, $this->activity, $this->employee, 'accident_with_leave', '2026-06-01');
    $other = createAccidentCase($this->otherCompany, $this->activity, $this->employee, 'accident_with_leave', '2026-06-01');

    $this->post($url, ['step' => 'close', 'result' => ['id' => $case->id], 'reason' => 'whatever', 'date' => '2026-05-01', 'details' => ''])
        ->assertInvalid(['reason', 'date', 'details']);
    $this->post($url, ['step' => 'close', 'result' => ['id' => $other->id], 'reason' => 'erroneous', 'date' => '2026-06-10', 'details' => 'Error'])
        ->assertInvalid(['result.id']);

    expect($other->fresh()->data)->not->toHaveKey('closure');
});

test('a case closed as not applicable or erroneous needs no notice, and an erroneous one does not count', function () {
    $erroneous = createAccidentCase($this->company, $this->activity, $this->employee, 'accident_with_leave', '2026-05-04');
    $erroneous->update(['data' => [...$erroneous->data, 'closure' => ['reason' => 'erroneous', 'date' => '2026-05-05', 'details' => 'Duplicado', 'document' => null]]]);
    $notApplicable = createAccidentCase($this->company, $this->activity, $this->employee, 'accident_without_leave', '2026-05-04');
    $notApplicable->update(['data' => [...$notApplicable->data, 'closure' => ['reason' => 'not_applicable', 'date' => '2026-05-05', 'details' => 'Fuera del trabajo', 'document' => null]]]);
    createAccidentCase($this->company, $this->activity, $this->employee, 'accident_with_leave', '2026-06-01');

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('notices', ['on_time' => 0, 'due' => 0, 'overdue' => 0])
                // Of the two cases that count, the one not applicable is closed.
                ->where('progress', 0.5)
            )
        );
});

test('the deadline of the notice skips the holidays of every company and of the company', function () {
    Holiday::create(['date' => '2020-06-05', 'name' => 'Feriado nacional', 'once' => false]);
    Holiday::create(['date' => '2026-06-08', 'name' => 'Aniversario', 'company_id' => $this->company->id, 'once' => true]);
    Holiday::create(['date' => '2026-06-09', 'name' => 'Aniversario Zeta', 'company_id' => $this->otherCompany->id, 'once' => true]);
    // Monday 2026-06-01: ten working days end on Monday 15, two more holidays move it to Wednesday 17.
    createAccidentCase($this->company, $this->activity, $this->employee, 'accident_with_leave', '2026-06-01');

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('registered_cases.data.0.pending_notice', ['due' => '2026-06-17', 'is_overdue' => false])
            )
        );
});
