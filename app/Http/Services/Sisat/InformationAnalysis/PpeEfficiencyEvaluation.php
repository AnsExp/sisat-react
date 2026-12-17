<?php

namespace App\Http\Services\Sisat\InformationAnalysis;

use App\Enums\PpeEfficiencyEvaluationStep;
use App\Http\Services\Sisat\StepChecklistResult;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;

/**
 * Also saves the replacement of each PPE (see PpeReplacement).
 */
class PpeEfficiencyEvaluation extends StepChecklistResult
{
    protected function steps(): string
    {
        return PpeEfficiencyEvaluationStep::class;
    }

    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        if (! in_array($validated['step'], ['replacement', 'deliver'], true)) {
            return parent::store($company, $module, $activity, $validated);
        }

        $record = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail($validated['result']['id']);

        $data = $record->data;

        if ($validated['step'] === 'replacement') {
            $months = $validated['replacement_months'] ?? null;
            $data['item']['replacement_months'] = $months === null ? null : (int) $months;
        } else {
            $data['deliveries'][] = ['date' => $validated['date'], 'user_id' => auth()->id()];
        }

        $record->update(['data' => $data]);

        return $record;
    }
}
