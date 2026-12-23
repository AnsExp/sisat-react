<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Vital signs of an employee, taken at one moment.
 *
 * @property int $id
 * @property int $employee_id
 * @property array<string, mixed> $data
 * @property Employee $employee
 * @property DispensaryCare|null $dispensaryCare
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['employee_id', 'data'])]
class VitalSign extends Model
{
    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function dispensaryCare()
    {
        return $this->hasOne(DispensaryCare::class, 'vital_signs_id');
    }
}
