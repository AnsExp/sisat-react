<?php

namespace App\Http\Services;

use App\Models\DispensaryCare;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

/**
 * Writes the cares of the dispensary together with their vital signs.
 */
class DispensaryCareService
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $vitalSigns
     */
    public function store(Employee $employee, array $attributes, array $vitalSigns): DispensaryCare
    {
        return DB::transaction(fn () => $employee->dispensaryCares()->create([
            ...$attributes,
            'vital_signs_id' => $employee->vitalSigns()->create(['data' => $vitalSigns])->id,
        ]));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $vitalSigns
     */
    public function update(DispensaryCare $care, array $attributes, array $vitalSigns): void
    {
        DB::transaction(function () use ($care, $attributes, $vitalSigns) {
            $care->update($attributes);
            $care->vitalSigns->update(['data' => $vitalSigns]);
        });
    }

    /**
     * The care goes first: deleting its vital signs would delete it in the
     * database, without leaving a trace in the audit log.
     */
    public function destroy(DispensaryCare $care): void
    {
        DB::transaction(function () use ($care) {
            $vitalSigns = $care->vitalSigns;

            $care->delete();
            $vitalSigns->delete();
        });
    }
}
