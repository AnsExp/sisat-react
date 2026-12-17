<?php

namespace App\Http\Requests\Sisat\InformationAnalysis;

use App\Enums\PpeEfficiencyEvaluationStep;
use App\Http\Requests\Sisat\StepChecklistRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Support\PpeReplacement;
use Illuminate\Http\Request;

/**
 * Besides the steps, each PPE has its replacement (see PpeReplacement):
 * "replacement" sets every how many months it is delivered again (empty
 * when it is not replaced) and "deliver" registers a delivery.
 */
class PpeEfficiencyEvaluation extends StepChecklistRules
{
    protected function steps(): string
    {
        return PpeEfficiencyEvaluationStep::class;
    }

    protected function itemsAreEntered(): bool
    {
        return true;
    }

    protected function actions(): array
    {
        return [...parent::actions(), 'replacement', 'deliver'];
    }

    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = parent::rules($request, $company, $module, $activity);

        if (in_array($request->input('step'), ['replacement', 'deliver'], true)) {
            $rules['result.id'] = ['required', 'integer', $this->itemOf($company, $activity)];
        }

        if ($request->input('step') === 'replacement') {
            $rules['replacement_months'] = ['nullable', 'integer', 'between:1,'.PpeReplacement::MAX_MONTHS];
        }

        if ($request->input('step') === 'deliver') {
            $rules['date'] = ['required', 'date', 'before_or_equal:today'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'replacement_months.*' => 'La vida útil debe estar entre 1 y '.PpeReplacement::MAX_MONTHS.' meses.',
            'date.required' => 'La fecha de entrega es obligatoria.',
            'date.date' => 'La fecha de entrega no es válida.',
            'date.before_or_equal' => 'La fecha de entrega no puede ser posterior a hoy.',
        ];
    }
}
