<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $employee_id
 * @property Employee $employee
 * @property string $key
 * @property string $value
 * @property Company $company
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['employee_id', 'key', 'value'])]
class EmployeeVitalSign extends Model
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
