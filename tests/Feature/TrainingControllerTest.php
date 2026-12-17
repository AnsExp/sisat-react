<?php

use App\Enums\Month;
use App\Enums\RiskLevel;
use App\Enums\TrainingMode;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\Training;
use App\Models\User;
use App\Modules\ActivityCalculator;
use Database\Seeders\TrainingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ActivityCalculator::flush();
    Storage::fake('local');
    Carbon::setTestNow('2026-06-15 10:00:00');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);
    $this->module = SisatModule::forceCreate(['name' => 'Comunicación y capacitación', 'slug' => 'communication-training']);
    $this->activity = SisatActivity::forceCreate([
        'name' => 'Capacitación en SST',
        'slug' => 'health-safety-training',
        'sisat_module_id' => $this->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * A programmed training; with $execution it is executed.
 *
 * @param  array<string, mixed>  $execution
 */
function createTraining(Company $company, string $activity, int $year, int $month, array $execution = []): Training
{
    return Training::forceCreate([
        'company_id' => $company->id, 'activity' => $activity, 'year' => $year,
        'month' => Month::fromNumber($month), 'called' => 10, ...$execution,
    ]);
}

function trainingExecution(array $overrides = []): array
{
    return ['executed_at' => '2026-06-14', 'mode' => 'internal', 'participants' => 8, 'evaluated' => 8, 'approved' => 6, ...$overrides];
}

test('the page shows the trainings of the year with their state and totals', function () {
    createTraining($this->company, 'Uso de EPP', 2026, 3, ['executed_at' => '2026-03-10', 'mode' => TrainingMode::EXTERNAL, 'participants' => 8, 'evaluated' => 8, 'approved' => 6]);
    createTraining($this->company, 'Inducción', 2026, 1);
    createTraining($this->company, 'Orden y limpieza', 2026, 11);
    createTraining($this->company, 'Del año pasado', 2025, 5);
    createTraining($this->otherCompany, 'Ajena', 2026, 2);

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/communication-training/health-safety-training')
            ->where('year', 2026)
            ->has('months', 12)
            ->where('modes', [['value' => 'internal', 'label' => 'Interna'], ['value' => 'external', 'label' => 'Externa']])
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('program.items', 3)
                ->where('program.items.0.activity', 'Inducción')
                ->where('program.items.0.state', 'late')
                ->where('program.items.1.state', 'done')
                ->where('program.items.1.month_label', 'Marzo')
                ->where('program.items.1.mode_label', 'Externa')
                ->where('program.items.1.executed_at', '2026-03-10')
                ->where('program.items.2.state', 'planned')
                ->where('program.totals', ['executed' => 1, 'due' => 2, 'participants' => 8, 'called' => 10, 'evaluated' => 8, 'approved' => 6])
                ->where('progress', 0.5)
            )
        );
});

test('a training is programmed, edited and removed', function () {
    $this->post(route('trainings.store'), ['activity' => ' Riesgo eléctrico ', 'year' => 2026, 'month' => 'july', 'called' => 12])
        ->assertSessionHasNoErrors();
    $training = Training::sole();

    expect($training->company_id)->toBe($this->company->id)
        ->and($training->activity)->toBe('Riesgo eléctrico')
        ->and($training->month)->toBe(Month::JULY)
        ->and($training->executed_at)->toBeNull();

    $this->put(route('trainings.update', $training), ['activity' => 'Riesgo eléctrico', 'year' => 2026, 'month' => 'august', 'called' => 15])
        ->assertSessionHasNoErrors();
    expect($training->fresh()->month)->toBe(Month::AUGUST)
        ->and($training->fresh()->called)->toBe(15);

    $this->delete(route('trainings.destroy', $training))->assertSessionHasNoErrors();
    $this->assertModelMissing($training);
});

test('the execution is registered, corrected and keeps every evidence', function () {
    $training = createTraining($this->company, 'Uso de EPP', 2026, 6);

    $this->post(route('trainings.execute', $training), trainingExecution([
        'document' => UploadedFile::fake()->createWithContent('asistencia.pdf', '%PDF-1.4 uno'),
    ]))->assertSessionHasNoErrors();

    $this->post(route('trainings.execute', $training), trainingExecution([
        'participants' => 9, 'evaluated' => 9, 'approved' => 9, 'mode' => 'external',
        'document' => UploadedFile::fake()->createWithContent('asistencia-corregida.pdf', '%PDF-1.4 dos'),
    ]))->assertSessionHasNoErrors();

    $training->refresh();
    expect($training->executed_at->toDateString())->toBe('2026-06-14')
        ->and($training->mode)->toBe(TrainingMode::EXTERNAL)
        ->and($training->participants)->toBe(9)
        ->and($training->documents)->toHaveCount(2);
});

test('the execution needs consistent figures', function (array $payload, string $field) {
    $training = createTraining($this->company, 'Uso de EPP', 2026, 6);

    $this->post(route('trainings.execute', $training), trainingExecution($payload))->assertInvalid([$field]);

    expect($training->fresh()->executed_at)->toBeNull();
})->with([
    'without mode' => [['mode' => null], 'mode'],
    'unknown mode' => [['mode' => 'mixta'], 'mode'],
    'in the future' => [['executed_at' => '2026-06-16'], 'executed_at'],
    'more evaluated than participants' => [['evaluated' => 9], 'evaluated'],
    'more approved than evaluated' => [['evaluated' => 5, 'approved' => 6], 'approved'],
    'evidence not a pdf' => [['document' => UploadedFile::fake()->create('foto.png', 10, 'image/png')], 'document'],
]);

test('an executed training can not call fewer workers than took part', function () {
    $training = createTraining($this->company, 'Uso de EPP', 2026, 6, ['executed_at' => '2026-06-10', 'mode' => TrainingMode::INTERNAL, 'participants' => 8, 'evaluated' => 8, 'approved' => 8]);

    $this->put(route('trainings.update', $training), ['activity' => 'Uso de EPP', 'year' => 2026, 'month' => 'june', 'called' => 7])
        ->assertInvalid(['called']);
});

test('the program needs a topic, a month and the called workers', function (array $payload, string $field) {
    $this->post(route('trainings.store'), ['activity' => 'Inducción', 'year' => 2026, 'month' => 'may', 'called' => 5, ...$payload])
        ->assertInvalid([$field]);

    expect(Training::count())->toBe(0);
})->with([
    'without topic' => [['activity' => ''], 'activity'],
    'month as a number' => [['month' => 5], 'month'],
    'nobody called' => [['called' => 0], 'called'],
]);

test('removing a training keeps its evidence files', function () {
    $training = createTraining($this->company, 'Uso de EPP', 2026, 6);
    $this->post(route('trainings.execute', $training), trainingExecution([
        'document' => UploadedFile::fake()->createWithContent('asistencia.pdf', '%PDF-1.4 uno'),
    ]));
    $document = $training->documents()->sole();

    $this->delete(route('trainings.destroy', $training))->assertSessionHasNoErrors();

    expect(Document::find($document->id))->toBeNull();
    Storage::disk('local')->assertExists($document->filepath);
});

test('a training of another company does not exist for this one', function () {
    $foreign = createTraining($this->otherCompany, 'Ajena', 2026, 6);

    $this->put(route('trainings.update', $foreign), ['activity' => 'Cambio', 'year' => 2026, 'month' => 'june', 'called' => 5])->assertNotFound();
    $this->post(route('trainings.execute', $foreign), trainingExecution())->assertNotFound();
    $this->delete(route('trainings.destroy', $foreign))->assertNotFound();

    expect($foreign->fresh()->activity)->toBe('Ajena');
});

test('the seeder programs trainings only for the companies with employees', function () {
    Employee::forceCreate(['first_name' => 'Ana', 'last_name' => 'Pérez', 'id_card' => '0102030405', 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $this->company->id]);

    $this->seed(TrainingSeeder::class);

    $trainings = Training::all();
    expect($trainings)->not->toBeEmpty()
        ->and($trainings->pluck('company_id')->unique()->all())->toBe([$this->company->id])
        ->and($trainings->every(fn (Training $training) => $training->called === 1))->toBeTrue()
        ->and($trainings->filter->isExecuted()->every(fn (Training $training) => $training->isDue() && $training->approved <= $training->evaluated))->toBeTrue();
});
