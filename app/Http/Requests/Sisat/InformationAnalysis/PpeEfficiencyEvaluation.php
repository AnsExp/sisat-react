<?php

namespace App\Http\Requests\Sisat\InformationAnalysis;

use App\Enums\PpeEfficiencyEvaluationStep;
use App\Http\Requests\Sisat\StepChecklistRules;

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
}
