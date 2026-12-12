<?php

namespace App\Http\Requests\Sisat\PreventiveActions;

use App\Enums\ControlHierarchy;
use App\Enums\ControlMeasureState;
use App\Enums\ControlRiskLevel;
use App\Http\Requests\Sisat\SisatRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "store" adds a control measure, "state" changes its state and "delete"
 * removes it.
 */
class HierarchyRiskControls implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = ['step' => ['required', 'string', Rule::in(['store', 'state', 'delete']), 'bail']];

        if ($request->input('step') === 'store') {
            $rules['hazard'] = ['required', 'string', 'max:160'];
            $rules['level'] = ['required', Rule::enum(ControlRiskLevel::class)];
            $rules['hierarchy'] = ['required', Rule::enum(ControlHierarchy::class)];
            $rules['measure'] = ['required', 'string', 'max:200'];
            $rules['owner'] = ['required', 'string', 'max:120'];
            $rules['due'] = ['required', 'date_format:Y-m-d'];
        }

        if (in_array($request->input('step'), ['state', 'delete'], true)) {
            $rules['result.id'] = [
                'required',
                'integer',
                Rule::exists('sisat_results', 'id')
                    ->where('company_id', $company->id)
                    ->where('sisat_activity_id', $activity->id),
            ];
        }

        if ($request->input('step') === 'state') {
            $rules['state'] = ['required', Rule::enum(ControlMeasureState::class)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hazard.required' => 'El peligro o riesgo es obligatorio.',
            'hazard.max' => 'El peligro o riesgo no debe exceder los :max caracteres.',
            'level.*' => 'Selecciona el nivel de riesgo.',
            'hierarchy.*' => 'Selecciona el nivel de la jerarquía.',
            'measure.required' => 'La medida es obligatoria.',
            'measure.max' => 'La medida no debe exceder los :max caracteres.',
            'owner.required' => 'El responsable es obligatorio.',
            'owner.max' => 'El responsable no debe exceder los :max caracteres.',
            'due.required' => 'El plazo es obligatorio.',
            'due.date_format' => 'El plazo no es una fecha válida.',
            'result.id.*' => 'La medida no existe.',
            'state.*' => 'El estado seleccionado no es válido.',
        ];
    }
}
