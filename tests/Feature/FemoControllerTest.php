<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Ciuo;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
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
            ->where('company.slug', 'alfa')
            ->missing('data')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('data.data.0.full_name', 'Ana Pérez')
                ->where('data.data.1.full_name', 'Carlos Pérez')
                ->where('data.meta.total', 2)
            )
        );
});

test('the employees of the selected company are listed with the filters applied', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    createFemoCompany('alfa', 'Alfa', ['Ana']);
    createFemoCompany('zeta', 'Zeta', ['Zoila', 'Bruno']);

    $this->get(route('femo.index', ['company' => 'zeta', 'search' => 'zoila']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('company.slug', 'zeta')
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
function validFemoPayload(array $overrides = []): array
{
    return [
        'evaluation_type' => 'newspaper',
        'attended_at' => '2026-12-01',
        'aptitude' => 'fit_with_restrictions',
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
        'priority_care' => ['pregnant' => 'on'],
        'blood_pressure' => '120/80',
        'temperature' => '36.5',
        'physical_exam' => ['2c' => 'on'],
        'risks' => ['fisico__ruido' => ['description' => 'Maquinaria', '3' => 'on']],
        'diagnoses' => [['code' => 'Z10.0', 'description' => 'Examen ocupacional', 'type' => 'def']],
        'gynecological' => ['family_planning' => 'yes', 'family_planning_method' => 'DIU'],
    ]))->assertSessionHasNoErrors();
});

test('the reason, the attention date and the aptitude are required', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->post(route('femo.store', femoEmployee()), [])
        ->assertSessionHasErrors([
            'evaluation_type' => 'Selecciona el motivo de consulta.',
            'attended_at' => 'El campo fecha de atención es obligatorio.',
            'aptitude' => 'Selecciona la aptitud médica.',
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
    'malformed cie-10 code' => [['diagnoses' => [['code' => '10Z']]], 'diagnoses.0.code', 'El código CIE-10 debe tener el formato Z10 o Z10.0.'],
    'more than six diagnoses' => [['diagnoses' => array_fill(0, 7, ['type' => 'pre'])], 'diagnoses', 'No se pueden registrar más de 6 elementos en diagnósticos.'],
]);

test('the femo form receives the ciuo and the vital signs of the employee', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = femoEmployee();
    $employee->vitalSigns()->createMany([
        ['key' => 'height', 'value' => '165'],
        ['key' => 'weight', 'value' => '60.5'],
        ['key' => 'laterality', 'value' => 'right'],
        ['key' => 'blood_type', 'value' => 'A+'],
    ]);

    $this->get(route('femo.form', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('femo/form')
            ->where('employee.ciuo.code', '4110')
            ->where('employee.ciuo.title', 'Empleado de oficina')
            ->where('employee.vital_signs.height', '165')
            ->where('employee.vital_signs.weight', '60.5')
            ->where('employee.vital_signs.laterality', 'right')
            ->where('employee.vital_signs.blood_type', 'A+')
        );
});
