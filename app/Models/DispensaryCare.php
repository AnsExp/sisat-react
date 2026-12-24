<?php

namespace App\Models;

use App\Enums\DispensaryCareDisposition;
use App\Enums\DispensaryCareType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A visit of an employee to the dispensary, hurt or ill.
 *
 * @property int $id
 * @property int $employee_id
 * @property int $vital_signs_id
 * @property int $cie_id
 * @property Carbon $date
 * @property DispensaryCareType $type
 * @property string $reason
 * @property string|null $instructions what the employee was told to do
 * @property list<array{medical_kit_id: int, medication: string, presentation: string, unit: string, quantity: int}>|null $medications copy of what was handed out; it never follows later changes of the medical kit
 * @property string $evaluation_physical
 * @property DispensaryCareDisposition $disposition
 * @property Carbon|null $next_date
 * @property Employee $employee
 * @property VitalSign $vitalSigns
 * @property Cie $cie
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'employee_id', 'vital_signs_id', 'cie_id', 'date', 'type',
    'reason', 'evaluation_physical', 'disposition', 'next_date',
    'instructions', 'medications',
])]
class DispensaryCare extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'type' => DispensaryCareType::class,
            'disposition' => DispensaryCareDisposition::class,
            'next_date' => 'date',
            'medications' => 'array',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function vitalSigns()
    {
        return $this->belongsTo(VitalSign::class, 'vital_signs_id');
    }

    public function cie()
    {
        return $this->belongsTo(Cie::class);
    }
}
