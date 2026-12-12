<?php

namespace App\Http\Requests\Sisat;

use App\Enums\EvaluationType;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rules to upload the diagnosis of an employee of the company. Each activity
 * extends it in App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class DiagnosisRules implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            'type' => ['required', Rule::enum(EvaluationType::class)],
            'document' => ['required', 'file'],
            'employee.id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
        ];
    }
}
