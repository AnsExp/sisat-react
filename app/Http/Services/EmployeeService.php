<?php

namespace App\Http\Services;

use App\Models\Company;
use App\Models\Employee;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @mixin Employee
 */
class EmployeeService
{
    public function store(Request $request, Company $company): Employee
    {
        return DB::transaction(function () use ($request, $company) {
            return Employee::create([
                'first_name' => $request->input('first_name'),
                'second_first_name' => $request->input('second_first_name'),
                'last_name' => $request->input('last_name'),
                'second_last_name' => $request->input('second_last_name'),
                'id_card' => $request->input('id_card'),
                'birthday' => $request->input('birthday'),
                'phone' => $request->input('phone'),
                'email' => $request->input('email'),
                'gender' => $request->input('gender'),
                'company_id' => $company->id,
                'position_id' => $request->input('position.id'),
                'workspace_id' => $request->input('workspace.id'),
            ]);
        });
    }

    public function update(Request $request, Employee $employee): Employee
    {
        return DB::transaction(function () use ($request, $employee) {

            $company = CurrentCompany::get($request);

            $employee->update([
                //
            ]);

            return $employee;
        });
    }

    /**
     * Saves the vital signs of the employee, one row per key. A key sent
     * empty removes the stored value.
     *
     * @param  array<string, string|int|float|null>  $vitalSigns
     */
    public function updateVitalSigns(Employee $employee, array $vitalSigns): void
    {
        DB::transaction(function () use ($employee, $vitalSigns) {
            foreach ($vitalSigns as $key => $value) {
                if ($value === null || $value === '') {
                    $employee->vitalSigns()->where('key', $key)->delete();

                    continue;
                }

                $employee->vitalSigns()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
            }
        });
    }

    public function destroy(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee->delete();
        });
    }
}
