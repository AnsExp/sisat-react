<?php

namespace App\Http\Services\Sisat\InformationAnalysis;

use App\Enums\IndustrialHygieneEvaluationStep;
use App\Http\Services\Sisat\StepChecklistResult;

class IndustrialHygieneEvaluation extends StepChecklistResult
{
    protected function steps(): string
    {
        return IndustrialHygieneEvaluationStep::class;
    }
}
