<?php

namespace App\Http\Requests\Sisat\GuidancePlanning;

use App\Enums\EvaluationType;
use App\Http\Requests\Sisat\SisatRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GeneralDiagnosis implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            'type' => ['required', Rule::enum(EvaluationType::class)],
            'document' => ['required', 'file'],
            'employee.id' => ['required', 'exists:employees,id'],
        ];
    }
}
