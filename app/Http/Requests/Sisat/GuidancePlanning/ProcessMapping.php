<?php

namespace App\Http\Requests\Sisat\GuidancePlanning;

use App\Http\Requests\Sisat\SisatRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class ProcessMapping implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = ['step' => ['required', 'string', Rule::in(['store', 'map', 'delete']), 'bail']];

        if ($request->input('step') === 'store') {
            $rules['name'] = ['required', 'string', 'max:255'];
        }

        if ($request->input('step') === 'map') {
            $rules['document'] = ['required', 'file', 'max:2048'];
            $rules['result.id'] = ['required', $this->processOf($company, $activity)];
        }

        if ($request->input('step') === 'delete') {
            $rules['result.id'] = ['required', $this->processOf($company, $activity)];
        }

        return $rules;
    }

    /**
     * The result must be a process of this company in this activity, so a
     * request can not change the processes of another company.
     */
    private function processOf(Company $company, SisatActivity $activity): Exists
    {
        return Rule::exists('sisat_results', 'id')
            ->where('company_id', $company->id)
            ->where('sisat_activity_id', $activity->id);
    }
}
