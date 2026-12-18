<?php

use App\Enums\RiskLevel;
use App\Enums\WorkAptitude;
use App\Models\Cie;
use App\Models\CIIU;
use App\Models\Ciuo;
use App\Models\Company;
use App\Models\Doctor;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\User;
use App\Models\VulnerabilityGroup;
use App\Rules\SignatureImage;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates a company with the given employee first names.
 *
 * @param  list<string>  $firstNames
 */
function createFemoCompany(string $slug, string $name, array $firstNames): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $ciuo = Ciuo::firstOrCreate(['code' => '4110'], ['level' => 4, 'title' => 'Empleado de oficina', 'definition' => 'Tareas de oficina.']);
    Cie::firstOrCreate(['code' => 'Z10.0'], ['description' => 'Examen de salud ocupacional']);

    $company = Company::forceCreate([
        'name' => $name,
        'slug' => $slug,
        'ruc' => str_pad((string) crc32($slug), 13, '0', STR_PAD_LEFT),
        'ciiu_id' => $ciiu->id,
    ]);

    foreach ($firstNames as $index => $firstName) {
        Employee::forceCreate([
            'first_name' => $firstName,
            'last_name' => 'Pérez',
            'id_card' => sprintf('%010d', $company->id * 1000 + $index),
            'birthday' => '1990-01-01',
            'hired_at' => '2020-01-01',
            'company_id' => $company->id,
            'ciuo_id' => $ciuo->id,
        ]);
    }

    return $company;
}

test('guests are redirected to the login page', function () {
    $this->get(route('femo.index'))->assertRedirect(route('login'));
});

test('the employees of the first company by name are listed by default', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createFemoCompany('zeta', 'Zeta', ['Zoila']);
    createFemoCompany('alfa', 'Alfa', ['Carlos', 'Ana']);

    $this->get(route('femo.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('femo/index')
            ->where('currentCompany.slug', 'alfa')
            ->missing('data')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('data.data.0.full_name', 'Ana Pérez')
                ->where('data.data.1.full_name', 'Carlos Pérez')
                ->where('data.meta.total', 2)
            )
        );
});

test('the employees of the current company are listed with the filters applied', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createFemoCompany('alfa', 'Alfa', ['Ana']);
    $zeta = createFemoCompany('zeta', 'Zeta', ['Zoila', 'Bruno']);

    $this->withSession(['current_company_id' => $zeta->id])
        ->get(route('femo.index', ['search' => 'zoila']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentCompany.slug', 'zeta')
            ->where('filters.search', 'zoila')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('data.data', 1)
                ->where('data.data.0.full_name', 'Zoila Pérez')
            )
        );
});

/**
 * The smallest FEMO evaluation the form can send.
 *
 * @return array<string, mixed>
 */
/**
 * A 1×1 JPEG as a data URL, like the signature pad sends it.
 */
function femoSignature(): string
{
    return SignatureImage::PREFIX.'/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/9oACAEBAAA/APn+iiigD//Z';
}

function validFemoPayload(array $overrides = []): array
{
    return [
        'evaluation_type' => 'newspaper',
        'attended_at' => '2026-12-01',
        'aptitude' => 'fit_with_restrictions',
        'weight' => '70',
        'height' => '175',
        'worker_signature' => femoSignature(),
        ...$overrides,
    ];
}

function femoEmployee(): Employee
{
    return createFemoCompany('alfa', 'Alfa', ['Ana'])->employees()->first();
}

test('a complete femo evaluation passes the validation', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = femoEmployee();

    $this->post(route('femo.store', $employee), validFemoPayload([
        'blood_pressure' => '120/80',
        'temperature' => '36.5',
        'physical_exam' => ['2c' => 'on'],
        'risks' => ['fisico__ruido' => ['description' => 'Maquinaria', '3' => 'on']],
        'diagnoses' => [['code' => 'Z10.0', 'description' => 'Examen ocupacional', 'type' => 'def']],
        'gynecological' => ['family_planning' => 'yes', 'family_planning_method' => 'DIU'],
    ]))->assertSessionHasNoErrors();
});

test('the reason, the attention date, the aptitude, the weight and the height are required', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->post(route('femo.store', femoEmployee()), [])
        ->assertSessionHasErrors([
            'evaluation_type' => 'Selecciona el motivo de consulta.',
            'attended_at' => 'El campo fecha de atención es obligatorio.',
            'aptitude' => 'Selecciona la aptitud médica.',
            'weight' => 'Ingresa el peso del empleado.',
            'height' => 'Ingresa la talla del empleado.',
        ]);
});

test('the date of the evaluation type is required', function (string $type, string $field, string $message) {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->post(route('femo.store', femoEmployee()), validFemoPayload(['evaluation_type' => $type]))
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'reintegro' => ['refound', 'return_date', 'El campo fecha de reintegro es obligatorio.'],
    'retiro' => ['withdrawal', 'last_work_day', 'El campo fecha del último día laboral es obligatorio.'],
]);

test('invalid femo values are rejected', function (array $input, string $field, string $message) {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->post(route('femo.store', femoEmployee()), validFemoPayload($input))
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'future attention date' => [['attended_at' => '2099-01-01'], 'attended_at', 'El campo fecha de atención no puede ser una fecha futura.'],
    'unknown aptitude' => [['aptitude' => 'fit_with_limitations'], 'aptitude', 'La aptitud médica seleccionada no es válida.'],
    'blood pressure without slash' => [['blood_pressure' => '120'], 'blood_pressure', 'La presión arterial debe tener el formato 120/80.'],
    'temperature out of range' => [['temperature' => '370'], 'temperature', 'El campo temperatura debe estar entre 30 y 45.'],
    'weight out of range' => [['weight' => '0'], 'weight', 'El campo peso debe estar entre 1 y 400.'],
    'height out of range' => [['height' => '400'], 'height', 'El campo talla debe estar entre 30 y 250.'],
    'unknown blood type' => [['blood_type' => 'C+'], 'blood_type', 'El grupo sanguíneo seleccionado no es válido.'],
    'unknown laterality' => [['laterality' => 'up'], 'laterality', 'La lateralidad seleccionada no es válida.'],
    'cie-10 code not in the catalog' => [['diagnoses' => [['code' => 'J06.9']]], 'diagnoses.0.code', 'Elige el diagnóstico de la lista CIE-10.'],
    'more than six diagnoses' => [['diagnoses' => array_fill(0, 7, ['type' => 'pre'])], 'diagnoses', 'No se pueden registrar más de 6 elementos en diagnósticos.'],
]);

test('the femo form receives the ciuo of the employee and no stored vital signs', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = femoEmployee();

    $this->get(route('femo.form', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('femo/form')
            ->where('employee.ciuo.code', '4110')
            ->where('employee.ciuo.title', 'Empleado de oficina')
            ->missing('employee.vital_signs')
        );
});

test('the femo form receives the hire date of the employee and the professional code of the user', function () {
    $this->actingAs(User::factory()->superAdmin()->create(['name' => 'Dra. Ruiz', 'professional_code' => 'MSP-7654321']));
    $employee = femoEmployee();
    $employee->update(['hired_at' => '2018-04-02']);

    $this->get(route('femo.form', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('employee.hired_at', '2018-04-02')
            ->where('auth.user.name', 'Dra. Ruiz')
            ->where('auth.user.professional_code', 'MSP-7654321')
        );
});

test('the femo form fills the professional from the doctor of the user, or leaves it to be typed', function () {
    $doctor = User::factory()->create(['name' => 'Dra. Ruiz']);
    Doctor::forceCreate(['user_id' => $doctor->id, 'id_card' => '1710000001', 'professional_code' => 'MSP-41001', 'specialty' => 'Medicina ocupacional', 'phone' => '0991234501', 'email' => 'ruiz@sisat.test']);
    $doctor->forceFill(['is_super_admin' => true])->save();
    $employee = femoEmployee();

    $this->actingAs($doctor)->get(route('femo.form', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->where('professional', ['professional_name' => 'Dra. Ruiz', 'professional_code' => 'MSP-41001'])
        );

    $this->actingAs(User::factory()->superAdmin()->create())->get(route('femo.form', $employee))
        ->assertInertia(fn (Assert $page) => $page->where('professional', null));
});

test('the femo evaluation of a doctor keeps the professional of the doctor, not the typed one', function () {
    Storage::fake('local');
    $doctor = User::factory()->superAdmin()->create(['name' => 'Dra. Ruiz']);
    Doctor::forceCreate(['user_id' => $doctor->id, 'id_card' => '1710000001', 'professional_code' => 'MSP-41001', 'specialty' => 'Medicina ocupacional', 'phone' => '0991234501', 'email' => 'ruiz@sisat.test']);
    $employee = femoEmployee();

    $this->actingAs($doctor)->post(route('femo.store', $employee), validFemoPayload([
        'professional_name' => 'Otro nombre',
        'professional_code' => 'OTRO',
    ]))->assertOk();

    expect($employee->documents()->first()->snapshot)->toMatchArray([
        'professional_name' => 'Dra. Ruiz',
        'professional_code' => 'MSP-41001',
    ]);
});

test('the femo evaluation of a user without doctor keeps the typed professional', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = femoEmployee();

    $this->post(route('femo.store', $employee), validFemoPayload([
        'professional_name' => 'Dr. Tipeado',
        'professional_code' => 'MSP-9',
    ]))->assertOk();

    expect($employee->documents()->first()->snapshot)->toMatchArray([
        'professional_name' => 'Dr. Tipeado',
        'professional_code' => 'MSP-9',
    ]);
});

test('the priority care of the femo form are the vulnerability groups in force today', function () {
    $this->travelTo('2026-06-15');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = femoEmployee();
    $disability = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);
    $elderly = VulnerabilityGroup::forceCreate(['slug' => 'adulto-mayor', 'name' => 'Adulto mayor']);
    EmployeeVulnerability::create(['employee_id' => $employee->id, 'vulnerability_group_id' => $disability->id, 'valid_from' => '2026-01-01']);
    EmployeeVulnerability::create(['employee_id' => $employee->id, 'vulnerability_group_id' => $elderly->id, 'valid_from' => '2025-01-01', 'valid_to' => '2025-12-31']);

    $this->get(route('femo.form', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('vulnerabilityGroups.0.name', 'Adulto mayor')
            ->where('vulnerabilityGroups.1.name', 'Discapacidad')
            ->has('employee.vulnerabilities', 1)
            ->where('employee.vulnerabilities.0.vulnerability_group_id', $disability->id)
        );
});

test('the femo evaluation and its certificate are saved as documents of the employee and downloaded in a zip', function () {
    Storage::fake('local');
    $this->travelTo('2026-12-14 10:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = femoEmployee();

    $response = $this->post(route('femo.store', $employee), validFemoPayload([
        'blood_pressure' => '120/80',
        'physical_exam' => ['2c' => 'on'],
        'risks' => ['fisico__ruido' => ['3' => 'on']],
        'diagnoses' => [['code' => 'Z10.0', 'description' => 'Examen ocupacional', 'type' => 'def']],
        'unknown_field' => 'no se guarda',
    ]));

    $response->assertOk()
        ->assertDownload("femo-{$employee->id_card}.zip")
        ->assertHeader('Content-Type', 'application/zip');

    expect($employee->refresh()->work_aptitude)->toBe(WorkAptitude::FIT_WITH_RESTRICTIONS);

    $documents = $employee->documents()->orderBy('key')->get();
    expect($documents->pluck('filename', 'key')->all())->toBe([
        'femo_certificate' => "certification-femo-{$employee->id_card}-2026-12-01.pdf",
        'femo_evaluation' => "evaluation-femo-{$employee->id_card}-2026-12-01.pdf",
    ]);

    foreach ($documents as $document) {
        expect($document->snapshot)->toMatchArray([
            'weight' => '70',
            'height' => '175',
            'body_mass_index' => 22.9,
            'blood_pressure' => '120/80',
            'diagnoses' => [['code' => 'Z10.0', 'description' => 'Examen ocupacional', 'type' => 'def']],
        ])
            ->and($document->snapshot)->not->toHaveKey('unknown_field')
            ->and($document->snapshot)->not->toHaveKey('worker_signature')
            ->and(Storage::disk('local')->get($document->filepath))->toContain('/Subtype /Image')
            ->and(Storage::disk('local')->get($document->filepath))->toStartWith('%PDF')
            ->and(hash('sha256', Storage::disk('local')->get($document->filepath)))->toBe($document->sha256);
    }

    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    expect([$zip->getNameIndex(0), $zip->getNameIndex(1)])->toBe([
        "certification-femo-{$employee->id_card}-2026-12-01.pdf",
        "evaluation-femo-{$employee->id_card}-2026-12-01.pdf",
    ]);
    $zip->close();
});

test('the worker must sign the femo evaluation with a jpeg image', function (?string $signature, string $message) {
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = femoEmployee();

    $this->post(route('femo.store', $employee), validFemoPayload(['worker_signature' => $signature]))
        ->assertInvalid(['worker_signature' => $message]);

    expect($employee->documents()->count())->toBe(0);
})->with([
    'without signature' => [null, 'El campo firma del trabajador es obligatorio.'],
    'not a data url' => ['firma', 'La firma no es válida. Vuelve a firmar.'],
    'a png' => ['data:image/png;base64,'.base64_encode("\x89PNG\r\n\x1a\n"), 'La firma no es válida. Vuelve a firmar.'],
    'jpeg prefix with other content' => [SignatureImage::PREFIX.base64_encode('no es una imagen'), 'La firma no es válida. Vuelve a firmar.'],
]);

test('an invalid femo evaluation saves no document', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = femoEmployee();

    $this->post(route('femo.store', $employee), validFemoPayload(['attended_at' => '']))
        ->assertSessionHasErrors('attended_at');

    expect($employee->documents()->count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('the femo evaluation of an employee of another company cannot be downloaded', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createFemoCompany('alfa', 'Alfa', []);
    $employee = createFemoCompany('zeta', 'Zeta', ['Zoila'])->employees()->first();

    $this->post(route('femo.store', $employee), validFemoPayload())->assertNotFound();

    expect($employee->documents()->count())->toBe(0);
});

/**
 * Data of the FEMO views: an evaluation with a diagnosis and the disability
 * group in force on the attention day.
 *
 * @return array<string, mixed>
 */
function femoViewData(Employee $employee): array
{
    $disability = VulnerabilityGroup::forceCreate(['slug' => 'discapacidad', 'name' => 'Discapacidad']);
    VulnerabilityGroup::forceCreate(['slug' => 'adulto-mayor', 'name' => 'Adulto mayor']);
    $employee->load(['company.ciiu', 'workspace', 'position', 'ciuo']);

    return [
        'employee' => $employee,
        'evaluation' => validFemoPayload([
            'evaluation_type' => 'withdrawal',
            'aptitude' => 'fit_with_restrictions',
            'blood_pressure' => '120/80',
            'weight' => '70',
            'height' => '175',
            'body_mass_index' => 22.9,
            'blood_type' => 'AB-',
            'laterality' => 'left',
            'diagnoses' => [['code' => 'Z10.0', 'description' => 'Examen ocupacional', 'type' => 'def']],
            'recommendations' => 'Pausas activas cada hora.',
            'professional_name' => 'Dra. Ruiz',
        ]),
        'vulnerabilityGroups' => VulnerabilityGroup::orderBy('name')->get(),
        'priorityCareGroupIds' => [$disability->id],
        'issuedAt' => now(),
        'workerSignature' => femoSignature(),
    ];
}

test('the femo evaluation pdf is filled with the evaluation and the priority care of the attention day', function () {
    $this->view('documents.femo-evaluation', femoViewData(femoEmployee()))
        ->assertSee('src="'.femoSignature().'"', false)
        ->assertSee('Pérez')
        ->assertSee('4110 · Empleado de oficina')
        ->assertSee('2026/12/01')
        ->assertSee('120/80')
        ->assertSee('22.9')
        ->assertSee('AB-')
        ->assertSee('Zurdo')
        ->assertSee('Z10.0')
        ->assertSee('Pausas activas cada hora.')
        ->assertSee('Dra. Ruiz')
        ->assertSeeInOrder(['>&nbsp;</span>Adulto mayor', '>X</span>Discapacidad'], false)
        ->assertSeeInOrder(['>X</span>RETIRO'], false)
        ->assertSeeInOrder(['>X</span>APTO CON LIMITACIONES'], false);
});

test('the femo certificate shows the fitness but never the diagnoses', function () {
    $this->view('documents.femo-certificate', femoViewData(femoEmployee()))
        ->assertSee('src="'.femoSignature().'"', false)
        ->assertSee('Pérez')
        ->assertSee('Pausas activas cada hora.')
        ->assertSee('Dra. Ruiz')
        ->assertSeeInOrder(['>X</span>APTO CON LIMITACIONES'], false)
        ->assertDontSee('Z10.0')
        ->assertDontSee('Examen ocupacional');
});
