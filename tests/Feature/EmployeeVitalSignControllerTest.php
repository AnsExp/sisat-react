<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates a company with one employee.
 */
function createEmployeeForVitalSigns(): Employee
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    $company = Company::forceCreate([
        'name' => 'Empresa acme',
        'slug' => 'acme',
        'ruc' => '0000000000001',
        'ciiu_id' => $ciiu->id,
    ]);

    return Employee::forceCreate([
        'first_name' => 'Ana',
        'last_name' => 'Pérez',
        'id_card' => '0102030405',
        'birthday' => '1990-01-01',
        'company_id' => $company->id,
    ]);
}

test('the vital signs of an employee are saved and shown', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createEmployeeForVitalSigns();

    $this->put(route('employees.vital-signs', $employee), [
        'height' => '172.5',
        'weight' => '68',
        'laterality' => 'left',
        'blood_type' => 'AB-',
    ])->assertRedirect(route('employees.show', $employee));

    $this->get(route('employees.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->where('employee.vital_signs', [
                'height' => '172.5',
                'weight' => '68',
                'laterality' => 'left',
                'laterality_label' => 'Zurdo',
                'blood_type' => 'AB-',
            ])
        );
});

test('updating the vital signs replaces the stored values and removes the empty ones', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createEmployeeForVitalSigns();
    $employee->vitalSigns()->createMany([
        ['key' => 'height', 'value' => '170'],
        ['key' => 'blood_type', 'value' => 'O+'],
    ]);

    $this->put(route('employees.vital-signs', $employee), [
        'height' => '175',
        'blood_type' => '',
    ])->assertSessionHasNoErrors();

    expect($employee->vitalSigns()->pluck('value', 'key')->all())->toBe(['height' => '175']);
});

test('invalid vital signs are rejected', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $employee = createEmployeeForVitalSigns();

    $this->put(route('employees.vital-signs', $employee), [
        'height' => '900',
        'weight' => 'abc',
        'laterality' => 'up',
        'blood_type' => 'C+',
    ])->assertSessionHasErrors(['height', 'weight', 'laterality', 'blood_type']);

    expect($employee->vitalSigns()->count())->toBe(0);
});
