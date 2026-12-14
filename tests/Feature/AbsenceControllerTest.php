<?php

use App\Enums\RiskLevel;
use App\Models\Absence;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates a company; the first one by name is the current company of a
 * super admin without a company in the session.
 */
function createAbsenceCompany(string $slug, string $name): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    return Company::forceCreate([
        'name' => $name,
        'slug' => $slug,
        'ruc' => str_pad((string) crc32($slug), 13, '0', STR_PAD_LEFT),
        'ciiu_id' => $ciiu->id,
    ]);
}

function createAbsenceEmployee(Company $company, string $firstName, ?Workspace $workspace = null): Employee
{
    static $sequence = 0;
    $sequence++;

    return Employee::forceCreate([
        'key' => Employee::generateKey(),
        'first_name' => $firstName,
        'last_name' => 'Pérez',
        'id_card' => sprintf('%010d', $sequence),
        'birthday' => '1990-01-01',
        'company_id' => $company->id,
        'workspace_id' => $workspace?->id,
    ]);
}

function createAbsence(Employee $employee, string $startsOn, string $endsOn, string $cause = 'common_illness', ?string $diagnosisCode = null): Absence
{
    return $employee->absence()->create([
        'starts_on' => $startsOn,
        'ends_on' => $endsOn,
        'cause' => $cause,
        'diagnosis_code' => $diagnosisCode,
    ]);
}

/**
 * @return array<string, mixed>
 */
function absencePayload(array $overrides = []): array
{
    return [
        'starts_on' => '2026-12-01',
        'ends_on' => '2026-12-03',
        'cause' => 'common_illness',
        ...$overrides,
    ];
}

/**
 * Stats of the absences dashboard of the current company.
 *
 * @param  array<string, string>  $query
 * @return array<string, mixed>
 */
function absenceDashboardStats(array $query = []): array
{
    $stats = [];

    test()->get(route('absences.dashboard', $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$stats) {
            $page->component('absence/dashboard')
                ->missing('stats')
                ->loadDeferredProps(function (Assert $reload) use (&$stats) {
                    $stats = $reload->toArray()['props']['stats'];
                });
        });

    return $stats;
}

/**
 * Ids of the absences of the list with the given filters, in order.
 *
 * @param  array<string, string>  $query
 * @return list<int>
 */
function listedAbsenceIds(array $query = []): array
{
    $ids = [];

    test()->get(route('absences.index', $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$ids) {
            $page->loadDeferredProps(function (Assert $reload) use (&$ids) {
                $ids = array_column($reload->toArray()['props']['data']['data'], 'id');
            });
        });

    return $ids;
}

beforeEach(function () {
    $this->travelTo('2026-12-14 10:00');
});

test('guests are redirected to the login page', function () {
    $this->get(route('absences.index'))->assertRedirect(route('login'));
    $this->get(route('absences.dashboard'))->assertRedirect(route('login'));
});

test('the absences of the current company are listed, the latest first', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createAbsenceCompany('alfa', 'Alfa');
    $ana = createAbsenceEmployee($company, 'Ana');
    $older = createAbsence($ana, '2026-03-01', '2026-03-02');
    $latest = createAbsence($ana, '2026-11-10', '2026-11-12', 'work_accident', 'S93.4');
    createAbsence(createAbsenceEmployee(createAbsenceCompany('zeta', 'Zeta'), 'Zoila'), '2026-11-20', '2026-11-20');

    $this->get(route('absences.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('absence/index')
            ->has('causes', 7)
            ->missing('data')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('data.data', 2)
                ->where('data.data.0.id', $latest->id)
                ->where('data.data.0.days', 3)
                ->where('data.data.0.cause_label', 'Accidente de trabajo')
                ->where('data.data.0.is_medical', true)
                ->where('data.data.0.diagnosis_code', 'S93.4')
                ->where('data.data.0.employee.full_name', 'Ana Pérez')
                ->where('data.data.1.id', $older->id)
            )
        );
});

test('the absences are filtered by employee, cause and dates', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createAbsenceCompany('alfa', 'Alfa');
    $ana = createAbsenceEmployee($company, 'Ana');
    $luis = createAbsenceEmployee($company, 'Luis');
    $anaIllness = createAbsence($ana, '2026-02-01', '2026-02-05');
    $anaLeave = createAbsence($ana, '2026-06-01', '2026-06-01', 'personal_leave');
    $luisIllness = createAbsence($luis, '2026-05-28', '2026-06-03');

    expect(listedAbsenceIds(['search' => 'ana']))->toBe([$anaLeave->id, $anaIllness->id])
        ->and(listedAbsenceIds(['search' => $luis->id_card]))->toBe([$luisIllness->id])
        ->and(listedAbsenceIds(['cause' => 'personal_leave']))->toBe([$anaLeave->id])
        ->and(listedAbsenceIds(['from' => '2026-06-02']))->toBe([$luisIllness->id])
        ->and(listedAbsenceIds(['to' => '2026-05-31']))->toBe([$luisIllness->id, $anaIllness->id])
        ->and(listedAbsenceIds(['cause' => 'nope', 'from' => 'ayer']))->toHaveCount(3);
});

test('the register form searches the employees of the current company', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createAbsenceCompany('alfa', 'Alfa');
    createAbsenceEmployee($company, 'Ana');
    createAbsenceEmployee($company, 'Luis');
    createAbsenceEmployee(createAbsenceCompany('zeta', 'Zeta'), 'Anabel');

    $this->get(route('absences.index', ['employee' => 'an']))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('employeeOptions')
            ->reloadOnly('employeeOptions', fn (Assert $reload) => $reload
                ->has('employeeOptions', 1)
                ->where('employeeOptions.0.full_name', 'Ana Pérez')
            )
        );
});

test('an absence is registered with its documents', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createAbsenceEmployee(createAbsenceCompany('alfa', 'Alfa'), 'Ana');

    $this->from(route('absences.index'))
        ->post(route('absences.store', $employee->key), absencePayload([
            'diagnosis_code' => ' j06.9 ',
            'notes' => 'Reposo médico.',
            'documents' => [
                UploadedFile::fake()->createWithContent('certificado.pdf', '%PDF-1.4 certificado'),
                UploadedFile::fake()->createWithContent('receta.png', 'receta'),
            ],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('absences.index'));

    $absence = $employee->absence()->sole();
    expect($absence->starts_on->toDateString())->toBe('2026-12-01')
        ->and($absence->ends_on->toDateString())->toBe('2026-12-03')
        ->and($absence->cause->value)->toBe('common_illness')
        ->and($absence->diagnosis_code)->toBe('J06.9')
        ->and($absence->notes)->toBe('Reposo médico.')
        ->and($absence->documents()->pluck('filename')->sort()->values()->all())->toBe(['certificado.pdf', 'receta.png'])
        ->and($absence->documents()->pluck('key')->unique()->all())->toBe(['absence_document']);

    foreach ($absence->documents as $document) {
        Storage::disk('local')->assertExists($document->filepath);
    }
});

test('an absence needs valid dates, cause and diagnosis code', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createAbsenceEmployee(createAbsenceCompany('alfa', 'Alfa'), 'Ana');

    $this->post(route('absences.store', $employee->key), [])
        ->assertSessionHasErrors(['starts_on', 'ends_on', 'cause']);

    $this->post(route('absences.store', $employee->key), absencePayload([
        'ends_on' => '2026-11-30',
        'cause' => 'vacaciones',
        'diagnosis_code' => 'gripe',
        'documents' => [UploadedFile::fake()->create('virus.exe', 10)],
    ]))->assertSessionHasErrors([
        'ends_on' => 'La fecha de fin no puede ser anterior a la de inicio.',
        'cause' => 'La causa seleccionada no es válida.',
        'diagnosis_code' => 'El código CIE-10 no es válido, p. ej. J06.9.',
        'documents.0' => 'Los documentos deben ser PDF, JPG o PNG.',
    ]);

    expect(Absence::count())->toBe(0);
});

test('an absence cannot share a day with another absence of the employee', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createAbsenceCompany('alfa', 'Alfa');
    $employee = createAbsenceEmployee($company, 'Ana');
    createAbsence($employee, '2026-12-01', '2026-12-03');
    createAbsence(createAbsenceEmployee($company, 'Luis'), '2026-12-05', '2026-12-06');

    $this->post(route('absences.store', $employee->key), absencePayload(['starts_on' => '2026-12-03', 'ends_on' => '2026-12-04']))
        ->assertSessionHasErrors(['starts_on' => 'El empleado ya tiene una ausencia del 01/12/2026 al 03/12/2026 que coincide con estas fechas.']);

    $this->post(route('absences.store', $employee->key), absencePayload(['starts_on' => '2026-12-04', 'ends_on' => '2026-12-06']))
        ->assertSessionHasNoErrors();

    expect($employee->absence()->count())->toBe(2);
});

test('a document already in the system or attached twice is rejected', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createAbsenceEmployee(createAbsenceCompany('alfa', 'Alfa'), 'Ana');
    $employee->documents()->create(['key' => 'other', 'filename' => 'old.pdf', 'filepath' => 'old.pdf', 'sha256' => hash('sha256', '%PDF old')]);

    $this->post(route('absences.store', $employee->key), absencePayload([
        'documents' => [
            UploadedFile::fake()->createWithContent('copia.pdf', '%PDF old'),
            UploadedFile::fake()->createWithContent('a.pdf', '%PDF new'),
            UploadedFile::fake()->createWithContent('b.pdf', '%PDF new'),
        ],
    ]))->assertSessionHasErrors([
        'documents.0' => 'El archivo copia.pdf ya está registrado en el sistema.',
        'documents.2' => 'El archivo b.pdf está adjunto dos veces.',
    ])->assertSessionDoesntHaveErrors('documents.1');

    expect(Absence::count())->toBe(0)
        ->and(Document::count())->toBe(1);
});

test('the absences of an employee of another company cannot be registered nor seen', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createAbsenceCompany('alfa', 'Alfa');
    $employee = createAbsenceEmployee(createAbsenceCompany('zeta', 'Zeta'), 'Zoila');

    $this->post(route('absences.store', $employee->key), absencePayload())->assertNotFound();
    $this->get(route('absences.employee', $employee->key))->assertNotFound();

    expect(Absence::count())->toBe(0);
});

test('the page of an employee shows their absences and the days lost this year', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createAbsenceCompany('alfa', 'Alfa');
    $employee = createAbsenceEmployee($company, 'Ana');
    createAbsence($employee, '2025-12-30', '2026-01-02');
    createAbsence($employee, '2026-05-04', '2026-05-05', 'personal_leave');
    $latest = createAbsence($employee, '2026-12-31', '2027-01-03');
    createAbsence(createAbsenceEmployee($company, 'Luis'), '2026-06-01', '2026-06-01');

    $this->get(route('absences.employee', $employee->key))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('absence/employee')
            ->where('employee.full_name', 'Ana Pérez')
            ->where('summary', ['year' => 2026, 'absences' => 3, 'days' => 5, 'medical_days' => 3])
            ->missing('data')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('data.data', 3)
                ->where('data.data.0.id', $latest->id)
                ->where('data.data.0.days', 4)
            )
        );
});

test('the dashboard sums the days of the period by cause, month, area, employee and diagnosis', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createAbsenceCompany('alfa', 'Alfa');
    $production = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $company->id]);
    $ana = createAbsenceEmployee($company, 'Ana', $production);
    $luis = createAbsenceEmployee($company, 'Luis');
    createAbsenceEmployee($company, 'Eva');
    createAbsenceEmployee($company, 'Rosa');

    createAbsence($ana, '2026-01-30', '2026-02-02', 'common_illness', 'J06.9');
    createAbsence($ana, '2026-02-10', '2026-02-10', 'personal_leave');
    createAbsence($luis, '2026-02-27', '2026-03-04', 'work_accident', 'S93.4');
    createAbsence($luis, '2026-04-01', '2026-04-01');
    createAbsence(createAbsenceEmployee(createAbsenceCompany('zeta', 'Zeta'), 'Zoila'), '2026-02-01', '2026-02-28');

    $stats = absenceDashboardStats(['from' => '2026-02-01', 'to' => '2026-03-31']);

    expect($stats['summary'])->toBe([
        'absences' => 3,
        'employees_absent' => 2,
        'lost_days' => 9,
        'medical_days' => 8,
        'employees_total' => 4,
        'period_days' => 59,
        'medical_rate' => round(8 / (4 * 59) * 100, 2),
    ]);
    expect(collect($stats['causes'])->pluck('days', 'cause')->all())->toMatchArray([
        'common_illness' => 2,
        'work_accident' => 6,
        'personal_leave' => 1,
        'unjustified' => 0,
    ]);
    expect($stats['trend'])->toBe([
        'granularity' => 'month',
        'buckets' => [
            ['from' => '2026-02-01', 'to' => '2026-02-28', 'medical_days' => 4, 'other_days' => 1],
            ['from' => '2026-03-01', 'to' => '2026-03-31', 'medical_days' => 4, 'other_days' => 0],
        ],
    ]);
    expect($stats['workspaces'])->toBe([
        ['name' => 'Sin área', 'absences' => 1, 'employees' => 1, 'days' => 6],
        ['name' => 'Producción', 'absences' => 2, 'employees' => 1, 'days' => 3],
    ]);
    expect(collect($stats['employees'])->map(fn (array $row) => [$row['full_name'], $row['days'], $row['medical_days']])->all())->toBe([
        ['Luis Pérez', 6, 6],
        ['Ana Pérez', 3, 2],
    ]);
    expect($stats['diagnoses'])->toBe([
        ['code' => 'S93.4', 'absences' => 1, 'days' => 6],
        ['code' => 'J06.9', 'absences' => 1, 'days' => 2],
    ]);
});

test('the dashboard shows the current year up to today without a valid period', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createAbsenceCompany('alfa', 'Alfa');

    $this->get(route('absences.dashboard', ['from' => '2026-05-01', 'to' => '2026-04-01']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', ['from' => '2026-01-01', 'to' => '2026-12-14'])
        );

    expect(absenceDashboardStats()['summary']['medical_rate'])->toBeNull();
});
