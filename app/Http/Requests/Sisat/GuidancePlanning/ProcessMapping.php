<?php

namespace App\Http\Requests\Sisat\GuidancePlanning;

use App\Http\Requests\Sisat\SisatRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Http\Request;

class ProcessMapping implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = ['step' => ['required', 'string', 'max:20', 'bail']];

        if ($request->input('step') === 'store') {
            $rules['name'] = ['required', 'string', 'max:255'];
        }

        return $rules;
    }
}
