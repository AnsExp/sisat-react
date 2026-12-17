<?php

namespace App\Http\Sisat\InformationAnalysis;

use App\Enums\PpeEfficiencyEvaluationStep;
use App\Http\Sisat\EnteredStepChecklistData;
use App\Models\SisatResult;
use App\Support\PpeReplacement;

class PpeEfficiencyEvaluation extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return PpeEfficiencyEvaluationStep::class;
    }

    protected function itemExtras(SisatResult $record): array
    {
        $replacement = new PpeReplacement($record);

        return [
            'replacement' => [
                'months' => $replacement->months(),
                'last_delivery' => $replacement->lastDelivery()?->toDateString(),
                'due' => $replacement->dueDate()?->toDateString(),
                'deliveries' => array_column($replacement->deliveries(), 'date'),
            ],
        ];
    }
}
