<?php

use App\Enums\RiskLevel;
use App\Models\Absence;
use App\Models\Cie;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Creates a company; the first one by name is the current company of a
 * super admin without a company in the session.
 */
function createAbsenceCompany(string $slug, string $name): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    Cie::firstOrCreate(['code' => 'J06.9'], ['description' => 'Infección aguda de las vías respiratorias superiores, no especificada']);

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
        'hired_at' => '2020-01-01',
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
 * Stats of the absences dashboard of the current company: the compared
 * periods and the detail of the most recent one.
 *
 * @param  list<array{from: string, to: string}>  $periods
 * @return array{periods: list<array<string, mixed>>, detail: array<string, mixed>}
 */
function absenceDashboardComparison(array $periods = []): array
{
    $stats = [];

    test()->get(route('absences.dashboard', $periods === [] ? [] : ['periods' => $periods]))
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
 * Detail stats of the absences dashboard for a single period.
 *
 * @param  array{from?: string, to?: string}  $period
 * @return array<string, mixed>
 */
function absenceDashboardStats(array $period = []): array
{
    return absenceDashboardComparison($period === [] ? [] : [$period])['detail'];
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
        'diagnosis_code' => 'Elige el diagnóstico de la lista CIE-10.',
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

test('a document attached twice is rejected, but one already in the system is not', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createAbsenceEmployee(createAbsenceCompany('alfa', 'Alfa'), 'Ana');
    $employee->documents()->create(['company_id' => $employee->company_id, 'key' => 'other', 'filename' => 'old.pdf', 'filepath' => 'old.pdf']);

    $this->post(route('absences.store', $employee->key), absencePayload([
        'documents' => [
            UploadedFile::fake()->createWithContent('copia.pdf', '%PDF old'),
            UploadedFile::fake()->createWithContent('a.pdf', '%PDF new'),
            UploadedFile::fake()->createWithContent('b.pdf', '%PDF new'),
        ],
    ]))->assertSessionHasErrors([
        'documents.2' => 'El archivo b.pdf está adjunto dos veces.',
    ])->assertSessionDoesntHaveErrors(['documents.0', 'documents.1']);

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

test('an absence is updated and the documents sent are added to its own', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createAbsenceEmployee(createAbsenceCompany('alfa', 'Alfa'), 'Ana');
    $absence = createAbsence($employee, '2026-12-01', '2026-12-03', 'common_illness', 'J06.9');
    $absence->documents()->create(['company_id' => $employee->company_id, 'key' => Absence::DOCUMENT_KEY, 'filename' => 'certificado.pdf', 'filepath' => 'certificado.pdf']);

    $this->from(route('absences.employee', $employee->key))
        ->put(route('absences.update', [$employee->key, $absence]), absencePayload([
            'starts_on' => '2026-12-02',
            'ends_on' => '2026-12-05',
            'cause' => 'personal_leave',
            'notes' => 'Trámite personal.',
            'documents' => [UploadedFile::fake()->createWithContent('permiso.pdf', '%PDF permiso')],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('absences.employee', $employee->key));

    $absence->refresh();
    expect($absence->starts_on->toDateString())->toBe('2026-12-02')
        ->and($absence->ends_on->toDateString())->toBe('2026-12-05')
        ->and($absence->cause->value)->toBe('personal_leave')
        ->and($absence->diagnosis_code)->toBeNull()
        ->and($absence->notes)->toBe('Trámite personal.')
        ->and($absence->documents()->pluck('filename')->sort()->values()->all())->toBe(['certificado.pdf', 'permiso.pdf']);
});

test('an updated absence may keep its days but not take those of another absence', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createAbsenceEmployee(createAbsenceCompany('alfa', 'Alfa'), 'Ana');
    $absence = createAbsence($employee, '2026-12-01', '2026-12-03');
    createAbsence($employee, '2026-12-06', '2026-12-07');

    $this->put(route('absences.update', [$employee->key, $absence]), absencePayload(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-06']))
        ->assertSessionHasErrors(['starts_on' => 'El empleado ya tiene una ausencia del 06/12/2026 al 07/12/2026 que coincide con estas fechas.']);

    $this->put(route('absences.update', [$employee->key, $absence]), absencePayload(['starts_on' => '2026-12-02', 'ends_on' => '2026-12-05']))
        ->assertSessionHasNoErrors();

    expect($absence->refresh()->ends_on->toDateString())->toBe('2026-12-05');
});

test('an updated absence keeps at most five documents in all', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createAbsenceEmployee(createAbsenceCompany('alfa', 'Alfa'), 'Ana');
    $absence = createAbsence($employee, '2026-12-01', '2026-12-03');
    foreach (range(1, 4) as $number) {
        $absence->documents()->create(['company_id' => $employee->company_id, 'key' => Absence::DOCUMENT_KEY, 'filename' => "{$number}.pdf", 'filepath' => "{$number}.pdf"]);
    }

    $this->put(route('absences.update', [$employee->key, $absence]), absencePayload([
        'documents' => [
            UploadedFile::fake()->createWithContent('a.pdf', '%PDF a'),
            UploadedFile::fake()->createWithContent('b.pdf', '%PDF b'),
        ],
    ]))->assertSessionHasErrors(['documents' => 'La ausencia ya tiene 4 documentos: se pueden adjuntar hasta 1 más.']);

    expect($absence->documents()->count())->toBe(4);
});

test('an absence is deleted with the records of its documents but never their files', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createAbsenceEmployee(createAbsenceCompany('alfa', 'Alfa'), 'Ana');
    $absence = createAbsence($employee, '2026-12-01', '2026-12-03');
    $kept = createAbsence($employee, '2026-12-06', '2026-12-07');
    Storage::disk('local')->put('documents/certificado.pdf', 'certificado');
    Storage::disk('local')->put('documents/compartido.pdf', 'compartido');
    $absence->documents()->create(['company_id' => $employee->company_id, 'key' => Absence::DOCUMENT_KEY, 'filename' => 'certificado.pdf', 'filepath' => 'documents/certificado.pdf']);
    $absence->documents()->create(['company_id' => $employee->company_id, 'key' => Absence::DOCUMENT_KEY, 'filename' => 'compartido.pdf', 'filepath' => 'documents/compartido.pdf']);
    $shared = $absence->documents()->where('filename', 'compartido.pdf')->sole();
    $employee->documents()->attach($shared);

    $this->from(route('absences.index'))
        ->delete(route('absences.destroy', [$employee->key, $absence]))
        ->assertRedirect(route('absences.index'));

    $this->assertModelMissing($absence);
    $this->assertModelExists($kept);
    // The shared document stays, now only with its other owner.
    expect(Document::pluck('id')->all())->toBe([$shared->id])
        ->and($shared->relationships()->pluck('documentable_type')->all())->toBe([Employee::class]);
    Storage::disk('local')->assertExists('documents/certificado.pdf');
    Storage::disk('local')->assertExists('documents/compartido.pdf');
});

test('the absences of another employee or company cannot be updated nor deleted', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $alfa = createAbsenceCompany('alfa', 'Alfa');
    $ana = createAbsenceEmployee($alfa, 'Ana');
    $luisAbsence = createAbsence(createAbsenceEmployee($alfa, 'Luis'), '2026-12-01', '2026-12-03');
    $zoila = createAbsenceEmployee(createAbsenceCompany('zeta', 'Zeta'), 'Zoila');
    $zoilaAbsence = createAbsence($zoila, '2026-12-01', '2026-12-03');

    $this->put(route('absences.update', [$ana->key, $luisAbsence]), absencePayload(['ends_on' => '2026-12-09']))->assertNotFound();
    $this->delete(route('absences.destroy', [$ana->key, $luisAbsence]))->assertNotFound();
    $this->put(route('absences.update', [$zoila->key, $zoilaAbsence]), absencePayload(['ends_on' => '2026-12-09']))->assertNotFound();
    $this->delete(route('absences.destroy', [$zoila->key, $zoilaAbsence]))->assertNotFound();

    expect($luisAbsence->refresh()->ends_on->toDateString())->toBe('2026-12-03')
        ->and($zoilaAbsence->refresh()->ends_on->toDateString())->toBe('2026-12-03');
});

test('updating and deleting absences need their own permissions', function () {
    $user = User::factory()->create();
    $company = createAbsenceCompany('alfa', 'Alfa');
    assignCompanyRole($user, $company, 'medico');
    Role::findByName('medico', 'web')->givePermissionTo(Permission::findOrCreate('read.absences', 'web'));
    $employee = createAbsenceEmployee($company, 'Ana');
    $absence = createAbsence($employee, '2026-12-01', '2026-12-03');

    $this->actingAs($user)->get(route('absences.employee', $employee->key))->assertOk();
    $this->put(route('absences.update', [$employee->key, $absence]), absencePayload(['ends_on' => '2026-12-09']))
        ->assertForbidden();
    $this->delete(route('absences.destroy', [$employee->key, $absence]))->assertForbidden();

    $this->assertModelExists($absence);
    expect($absence->refresh()->ends_on->toDateString())->toBe('2026-12-03');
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

    $this->get(route('absences.dashboard', ['periods' => [['from' => '2026-05-01', 'to' => '2026-04-01']]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', ['periods' => [['from' => '2026-01-01', 'to' => '2026-12-14']]])
            ->where('maxPeriods', 4)
        );

    expect(absenceDashboardStats()['summary']['medical_rate'])->toBeNull();
});

test('the absence dashboard counts the employees dismissed during the period, not before', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createAbsenceCompany('alfa', 'Alfa');
    createAbsenceEmployee($company, 'Ana');
    $luis = createAbsenceEmployee($company, 'Luis');
    createAbsence($luis, '2026-06-01', '2026-06-03');
    $luis->update(['fired_at' => '2026-07-15']);
    $marta = createAbsenceEmployee($company, 'Marta');
    createAbsence($marta, '2025-11-03', '2025-11-04');
    $marta->update(['fired_at' => '2025-12-20']);

    $stats = absenceDashboardStats(['from' => '2026-01-01', 'to' => '2026-12-14']);

    expect($stats['summary']['employees_total'])->toBe(2)
        ->and($stats['summary']['lost_days'])->toBe(3)
        ->and($stats['employees'][0])->toMatchArray(['full_name' => 'Luis Pérez', 'dismissed' => true]);

    expect(absenceDashboardStats(['from' => '2025-11-01', 'to' => '2025-11-30'])['summary']['employees_total'])->toBe(3);
});

test('the absence dashboard compares periods by start date and details the most recent one', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $company = createAbsenceCompany('alfa', 'Alfa');
    $ana = createAbsenceEmployee($company, 'Ana');
    $luis = createAbsenceEmployee($company, 'Luis');
    createAbsence($ana, '2025-03-10', '2025-03-14', 'common_illness', 'J06.9');
    createAbsence($luis, '2026-03-02', '2026-03-03', 'personal_leave');
    createAbsence($luis, '2026-03-30', '2026-04-02', 'work_accident', 'S93.4');

    $stats = absenceDashboardComparison([
        ['from' => '2026-03-01', 'to' => '2026-03-31'],
        ['from' => '2025-03-01', 'to' => '2025-03-31'],
    ]);

    expect(collect($stats['periods'])->map(fn (array $period) => [
        $period['key'], $period['from'], $period['summary']['lost_days'], $period['summary']['medical_days'],
    ])->all())->toBe([
        ['p1', '2025-03-01', 5, 5],
        ['p2', '2026-03-01', 4, 2],
    ]);
    expect(collect($stats['periods'][1]['causes'])->pluck('days', 'cause')->all())->toMatchArray([
        'personal_leave' => 2,
        'work_accident' => 2,
        'common_illness' => 0,
    ]);
    expect($stats['detail']['summary']['lost_days'])->toBe(4)
        ->and(collect($stats['detail']['employees'])->pluck('full_name')->all())->toBe(['Luis Pérez'])
        ->and($stats['detail']['diagnoses'])->toBe([['code' => 'S93.4', 'absences' => 1, 'days' => 2]]);
});

test('the absence dashboard compares at most four periods and ignores invalid ones', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createAbsenceCompany('alfa', 'Alfa');

    $this->get(route('absences.dashboard', ['periods' => [
        ['from' => '2026-01-01', 'to' => '2026-01-31'],
        ['from' => '2026-02-31', 'to' => '2026-03-01'],
        ['from' => '2026-02-01', 'to' => '2026-02-28'],
        ['from' => '2026-03-01', 'to' => '2026-03-31'],
        ['from' => '2026-04-01', 'to' => '2026-04-30'],
        ['from' => '2026-05-01', 'to' => '2026-05-31'],
    ]]))->assertInertia(fn (Assert $page) => $page
        ->where('filters.periods', [
            ['from' => '2026-01-01', 'to' => '2026-01-31'],
            ['from' => '2026-02-01', 'to' => '2026-02-28'],
            ['from' => '2026-03-01', 'to' => '2026-03-31'],
            ['from' => '2026-04-01', 'to' => '2026-04-30'],
        ])
    );
});
