<?php

namespace App\Http\Services;

use App\Models\Ciuo;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @mixin Employee
 */
class EmployeeService
{
    public function store(Request $request, Company $company): Employee
    {
        return DB::transaction(fn () => Employee::create([
            ...$this->attributes($request),
            'company_id' => $company->id,
        ]));
    }

    public function update(Request $request, Employee $employee): Employee
    {
        return DB::transaction(function () use ($request, $employee) {
            $employee->update($this->attributes($request));

            return $employee;
        });
    }

    /**
     * The employee data sent by the form. The occupation is sent by its CIUO
     * code; without one the employee has no occupation.
     *
     * @return array<string, mixed>
     */
    private function attributes(Request $request): array
    {
        $ciuoCode = $request->input('ciuo.code');

        return [
            'first_name' => $request->input('first_name'),
            'second_first_name' => $request->input('second_first_name'),
            'last_name' => $request->input('last_name'),
            'second_last_name' => $request->input('second_last_name'),
            'id_card' => $request->input('id_card'),
            'birthday' => $request->input('birthday'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
            'gender' => $request->input('gender'),
            'position_id' => $request->input('position.id'),
            'workspace_id' => $request->input('workspace.id'),
            'ciuo_id' => $ciuoCode ? Ciuo::where('code', $ciuoCode)->value('id') : null,
        ];
    }

    /**
     * Applies the chosen vulnerability group to the one in force today,
     * keeping the history the vulnerability dashboard reads:
     * - the same group keeps its start date and takes the new end date and
     *   notes;
     * - another group, or none, ends the one in force yesterday (it is
     *   removed when it started today, as a correction) and the new group
     *   starts today.
     *
     * @param  array{vulnerability_group_id?: int|string|null, valid_to?: string|null, notes?: string|null}  $data
     */
    public function updateVulnerability(Employee $employee, array $data): void
    {
        $groupId = filled($data['vulnerability_group_id'] ?? null) ? (int) $data['vulnerability_group_id'] : null;
        $details = [
            'valid_to' => $data['valid_to'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];

        DB::transaction(function () use ($employee, $groupId, $details) {
            $current = $employee->currentVulnerability()->first();

            if ($current !== null && $current->vulnerability_group_id === $groupId) {
                $current->update($details);

                return;
            }

            if ($current !== null) {
                $current->valid_from->isToday()
                    ? $current->delete()
                    : $current->update(['valid_to' => today()->subDay()]);
            }

            if ($groupId !== null) {
                $employee->employeeVulnerability()->create([
                    ...$details,
                    'vulnerability_group_id' => $groupId,
                    'valid_from' => today(),
                ]);
            }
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
