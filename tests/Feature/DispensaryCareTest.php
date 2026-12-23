<?php

use App\Enums\DispensaryCareDisposition;
use App\Enums\DispensaryCareType;
use App\Models\Cie;
use App\Models\DispensaryCare;
use App\Models\Employee;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->employee = Employee::forceCreate([
        'key' => Employee::generateKey(), 'first_name' => 'Ana', 'last_name' => 'Pérez', 'id_card' => validIdCard(1),
        'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => createRoleCompany('Acme')->id,
    ]);
    $this->cie = Cie::create(['code' => 'S61.0', 'description' => 'Herida de dedo(s) de la mano']);
    $this->vitalSigns = $this->employee->vitalSigns()->create(['data' => ['heart_rate' => 72]]);
    $this->care = $this->employee->dispensaryCares()->create([
        'vital_signs_id' => $this->vitalSigns->id,
        'cie_id' => $this->cie->id,
        'date' => '2026-12-23',
        'type' => 'work_accident',
        'reason' => 'Corte en el dedo',
        'evaluation_physical' => 'Herida superficial de 1 cm',
        'disposition' => 'return_with_restrictions',
        'next_date' => '2026-12-28',
    ]);
});

test('a care keeps its employee, vital signs and diagnosis', function () {
    $care = DispensaryCare::sole();

    expect($care->type)->toBe(DispensaryCareType::WORK_ACCIDENT)
        ->and($care->disposition)->toBe(DispensaryCareDisposition::RETURN_WITH_RESTRICTIONS)
        ->and($care->date->toDateString())->toBe('2026-12-23')
        ->and($care->next_date->toDateString())->toBe('2026-12-28')
        ->and($care->employee->is($this->employee))->toBeTrue()
        ->and($care->cie->is($this->cie))->toBeTrue()
        ->and($care->vitalSigns->data)->toBe(['heart_rate' => 72])
        ->and($this->vitalSigns->dispensaryCare->is($care))->toBeTrue();
});

test('a diagnosis used in a care can not be deleted', function () {
    expect(fn () => $this->cie->delete())->toThrow(QueryException::class)
        ->and(DispensaryCare::count())->toBe(1);
});
