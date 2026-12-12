<?php

namespace App\Http\Sisat\GuidancePlanning;

use App\Http\Resources\DocumentResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Sisat\ActivityData;
use App\Models\Company;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Inertia\Inertia;

class GeneralDiagnosis implements ActivityData
{
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            'data' => Inertia::defer(function () use ($company) {
                $employees = $company->employees()->with(['workspace', 'position'])->orderBy('first_name')->paginate(config('app.page_limit'));

                return EmployeeResource::collection($employees);
            }),
            'documents' => Inertia::optional(function () {
                $employeeId = request('employeeId');
                $employee = Employee::find($employeeId);
                if (! $employee) {
                    return [];
                }

                return DocumentResource::collection($employee->documents()->where('key', 'general_diagnosis')->get())->resolve();
            }),
        ];
    }
}
