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
    $this->module = SisatModule::forceCreate(['name' => 'Salud general', 'slug' => 'general-health-care']);
    [$this->employee] = array_map(fn (string $name, string $idCard) => Employee::forceCreate([
        'first_name' => $name, 'last_name' => 'Pérez', 'id_card' => $idCard, 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id,
    ]), ['Ana', 'Luis'], ['0102030405', '0102030406']);
});

afterEach(fn () => Carbon::setTestNow());

function healthCareActivity(string $slug): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => test()->module->id,
        'responsable' => WorkStaff::PROFESSIONAL_MEDICAL,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
}

function postHealthCare(SisatActivity $activity, array $payload): TestResponse
{
    return test()->post(route('sisat.result', [test()->module, $activity]), $payload);
}

test('the immunization covers only the registered exposed workers', function () {
    $activity = healthCareActivity('immunization-program');
    $dose = ['employee' => ['id' => $this->employee->id], 'date' => '2026-06-01', 'state' => 'en_curso', 'fields' => ['vacuna' => 'Hepatitis B', 'dosis' => '1/3']];

    postHealthCare($activity, $dose)->assertRedirect()->assertSessionHasNoErrors();
    postHealthCare($activity, [...$dose, 'state' => 'esquema_completo', 'fields' => ['vacuna' => 'Hepatitis B', 'dosis' => '3/3']])->assertRedirect()->assertSessionHasNoErrors();
    postHealthCare($activity, [...$dose, 'fields' => ['vacuna' => 'Otra']])->assertInvalid(['fields.vacuna']);

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/general-health-care/immunization-program')
        ->where('board.population', 'Trabajadores expuestos')
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('workers.meta.total', 1)
            ->where('workers.data.0.record.fields.dosis', '3/3')
            ->where('workers.data.0.record.history_count', 1)
            ->where('progress', 1)
            ->etc()));
});

test('the yearly programs show their own participation', function (string $slug, string $participation) {
    $activity = healthCareActivity($slug);

    foreach ([5, 6] as $month) {
        postHealthCare($activity, ['step' => 'store', 'name' => "Actividad {$month}", 'year' => 2026, 'month' => $month, 'invited' => 20])->assertRedirect()->assertSessionHasNoErrors();
    }

    postHealthCare($activity, ['step' => 'execute', 'result' => ['id' => SisatResult::oldest('id')->first()->id], 'date' => '2026-05-20', 'participants' => 15])->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component("sisat/modules/general-health-care/{$slug}")
        ->where('board.participation', $participation)
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('progress', 0.5)
            ->where('program.totals.participants', 15)
            ->etc()));
})->with([
    ['public-health-programs', 'Tamizados / elegibles'],
    ['workplace-mental-health-program', 'Participantes / trabajadores'],
]);

test('a referral advances and counts in the stages it reached', function () {
    $activity = healthCareActivity('primary-health-care-program');

    foreach (['oftalmologia', 'salud_mental'] as $type) {
        postHealthCare($activity, ['step' => 'store', 'type' => $type, 'employee' => ['id' => $this->employee->id], 'date' => '2026-06-01'])->assertRedirect()->assertSessionHasNoErrors();
    }

    foreach (['atendido', 'referido'] as $stage) {
        postHealthCare($activity, ['step' => 'advance', 'result' => ['id' => SisatResult::oldest('id')->first()->id], 'from' => $stage, 'date' => '2026-06-10', 'details' => 'Detalle'])->assertRedirect()->assertSessionHasNoErrors();
    }

    // The keys "referido" and "contrarreferencia" are used by the indicator of the page.
    $this->get(route('sisat.activity', [$this->module, $activity]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('sisat/modules/general-health-care/primary-health-care-program')
        ->where('board.item', 'Referencia')
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('totals', ['atendido' => 2, 'referido' => 1, 'contrarreferencia' => 1, 'seguimiento_cerrado' => 0])
            ->where('contrarreferencia_cases.data.0.type_label', 'Oftalmología')
            ->where('progress', 0)
            ->etc()));
});

test('the module and its activities are shown on the sisat page', function () {
    healthCareActivity('immunization-program');

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.modules.0.slug', 'general-health-care')
                ->where('compliance.modules.0.activities.0.slug', 'immunization-program')
            )
        );
});
