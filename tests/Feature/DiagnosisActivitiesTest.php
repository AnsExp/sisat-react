<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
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
    Carbon::setTestNow('2026-06-15 10:00:00');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);
    $this->module = SisatModule::forceCreate(['name' => 'Orientación', 'slug' => 'guidance-planning']);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * Creates the activity and an employee per case of its documents.
 */
function diagnosisActivity(string $slug): SisatActivity
{
    $key = str_replace('-', '_', $slug);
    $otherKey = $key === 'general_diagnosis' ? 'mental_diagnosis' : 'general_diagnosis';

    // Name of the employee => [key, uploaded at] of each document.
    $documents = [
        'Actual' => [[$key, '2026-01-10 10:00:00']],
        'Antiguo' => [[$key, '2025-06-15 09:59:59']],
        'Limite' => [[$key, '2025-06-15 10:00:00']],
        'Otro' => [[$otherKey, '2026-01-10 10:00:00']],
        'Renovado' => [[$key, '2024-01-10 10:00:00'], [$key, '2026-02-10 10:00:00']],
        'Sin' => [],
    ];

    foreach (array_keys($documents) as $index => $name) {
        $employee = diagnosisEmployee(test()->company, $name, "010203040{$index}");

        foreach ($documents[$name] as [$documentKey, $uploadedAt]) {
            $employee->documents()->forceCreate(['company_id' => $employee->company_id, 'key' => $documentKey, 'filename' => "{$uploadedAt}.pdf", 'filepath' => 'a.pdf', 'created_at' => $uploadedAt]);
        }
    }

    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => test()->module->id,
        'responsable' => WorkStaff::PROFESSIONAL_MEDICAL,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
}

function diagnosisEmployee(Company $company, string $name, string $idCard): Employee
{
    return Employee::forceCreate(['first_name' => $name, 'last_name' => 'Pérez', 'id_card' => $idCard, 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $company->id]);
}

dataset('diagnoses', ['general-diagnosis', 'physical-diagnosis', 'mental-diagnosis']);

test('the employees are filtered by a diagnosis of a year ago or less', function (string $slug, ?string $filter, array $names) {
    $activity = diagnosisActivity($slug);

    $this->get(route('sisat.activity', [$this->module, $activity, 'filter' => $filter]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component("sisat/modules/guidance-planning/{$slug}")
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('data.data', fn ($employees) => $employees->pluck('first_name')->all() === $names)
                ->etc()));
})->with('diagnoses')->with([
    'all' => [null, ['Actual', 'Antiguo', 'Limite', 'Otro', 'Renovado', 'Sin']],
    'diagnosed' => ['diagnosed', ['Actual', 'Limite', 'Renovado']],
    'undiagnosed' => ['undiagnosed', ['Antiguo', 'Otro', 'Sin']],
]);

test('the documents of an employee are only those of the diagnosis, the last first', function (string $slug) {
    $activity = diagnosisActivity($slug);
    $foreign = diagnosisEmployee($this->otherCompany, 'Ajeno', '0999999999');
    $foreign->documents()->forceCreate(['company_id' => $foreign->company_id, 'key' => str_replace('-', '_', $slug), 'filename' => 'x.pdf', 'filepath' => 'x.pdf']);

    $expected = [
        'Renovado' => ['2026-02-10 10:00:00.pdf', '2024-01-10 10:00:00.pdf'],
        'Otro' => [],
        'Ajeno' => [],
    ];

    foreach ($expected as $name => $filenames) {
        $this->get(route('sisat.activity', [$this->module, $activity, 'employeeId' => Employee::firstWhere('first_name', $name)->id]))
            ->assertInertia(fn (Assert $page) => $page->reloadOnly('documents', fn (Assert $reload) => $reload
                ->where('documents', fn ($documents) => $documents->pluck('filename')->all() === $filenames)
                ->etc()));
    }
})->with('diagnoses');

test('a diagnosis is uploaded with the key of its activity', function (string $slug) {
    Storage::fake('local');
    $activity = diagnosisActivity($slug);
    $employee = Employee::firstWhere('first_name', 'Sin');
    $foreign = diagnosisEmployee($this->otherCompany, 'Ajeno', '0999999999');
    $url = route('sisat.result', [$this->module, $activity]);
    $file = UploadedFile::fake()->createWithContent('examen.pdf', '%PDF-1.4 examen');

    $this->post($url, [])->assertInvalid(['type', 'document', 'employee.id']);
    $this->post($url, ['type' => 'income', 'document' => $file, 'employee' => ['id' => $foreign->id]])->assertInvalid(['employee.id']);
    $this->post($url, ['type' => 'income', 'document' => $file, 'employee' => ['id' => $employee->id]])->assertRedirect()->assertSessionHasNoErrors();

    expect($employee->documents()->sole())
        ->key->toBe(str_replace('-', '_', $slug))
        ->filename->toBe('examen.pdf');
})->with('diagnoses');

test('the progress is the employees with a current diagnosis out of all of them', function (string $slug) {
    $activity = diagnosisActivity($slug);
    $foreign = diagnosisEmployee($this->otherCompany, 'Ajeno', '0999999999');
    $foreign->documents()->create(['company_id' => $foreign->company_id, 'key' => str_replace('-', '_', $slug), 'filename' => 'x.pdf', 'filepath' => 'x.pdf']);

    // "Actual", "Limite" and "Renovado" out of six employees.
    expect(ActivityCalculator::calculate($this->company, $activity))->toEqual(0.5);
})->with('diagnoses');

test('the progress is zero without employees', function (string $slug) {
    $activity = diagnosisActivity($slug);

    expect(ActivityCalculator::calculate($this->otherCompany, $activity))->toEqual(0);
})->with('diagnoses');
