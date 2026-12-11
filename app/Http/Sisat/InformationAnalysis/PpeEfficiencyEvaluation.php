<?php

namespace App\Http\Sisat\InformationAnalysis;

use App\Enums\PpeEfficiencyEvaluationStep;
use App\Http\Sisat\EnteredStepChecklistData;

class PpeEfficiencyEvaluation extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return PpeEfficiencyEvaluationStep::class;
    }
}
