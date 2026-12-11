<?php

namespace App\Http\Requests\Sisat\InformationAnalysis;

use App\Enums\IndustrialHygieneEvaluationStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class IndustrialHygieneEvaluation extends StepChecklistRules
{
    protected function steps(): string
    {
        return IndustrialHygieneEvaluationStep::class;
    }

    protected function itemsAreEntered(): bool
    {
        return true;
    }
}
