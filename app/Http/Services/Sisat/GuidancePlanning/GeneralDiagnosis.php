<?php

namespace App\Http\Services\Sisat\GuidancePlanning;

use App\Http\Services\Sisat\StoresActivityResult;
use App\Models\Company;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;

class GeneralDiagnosis implements StoresActivityResult
{
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        $employee = Employee::find($validated['employee']['id']);
        $document = store_document($validated['document']);
        $employee->documents()->create([
            'key' => 'general_diagnosis',
            ...$document,
        ]);

        return SisatResult::make();
    }
}
