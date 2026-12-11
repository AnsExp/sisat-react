<?php

namespace App\Http\Sisat\InformationAnalysis;

use App\Enums\IndustrialHygieneEvaluationStep;
use App\Http\Sisat\EnteredStepChecklistData;

class IndustrialHygieneEvaluation extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return IndustrialHygieneEvaluationStep::class;
    }
}
