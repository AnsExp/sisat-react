<?php

namespace App\Http\Services;

use App\Enums\EmployeeDocumentType;
use App\Models\Ciuo;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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
            'hired_at' => $request->input('hired_at'),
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
     * Dismisses the employee on the given day: they leave the company's
     * list and metrics, and keep their record and history.
     */
    public function dismiss(Employee $employee, string $dismissedAt): void
    {
        $employee->update(['fired_at' => $dismissedAt]);
    }

    /**
     * Readmits a dismissed employee: they work in the company again.
     */
    public function readmit(Employee $employee): void
    {
        $employee->update(['fired_at' => null]);
    }

    /**
     * Saves a file in the record of the employee, with the date written on it.
     */
    public function storeDocument(Employee $employee, EmployeeDocumentType $type, string $date, UploadedFile $file): Document
    {
        return DB::transaction(function () use ($employee, $type, $date, $file) {
            $document = put_document($file->getContent(), $file->getClientOriginalName(), $employee->company, $type->value, ['date' => $date]);
            $employee->documents()->attach($document);

            return $document;
        });
    }
}
