<?php

namespace App\Http\Services\Sisat\InformationAnalysis;

use App\Enums\PpeEfficiencyEvaluationStep;
use App\Http\Services\Sisat\StepChecklistResult;

class PpeEfficiencyEvaluation extends StepChecklistResult
{
    protected function steps(): string
    {
        return PpeEfficiencyEvaluationStep::class;
    }
}
