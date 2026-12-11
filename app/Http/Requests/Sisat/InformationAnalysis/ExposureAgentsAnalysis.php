<?php

namespace App\Http\Requests\Sisat\InformationAnalysis;

use App\Enums\ExposureAgentsAnalysisStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class ExposureAgentsAnalysis extends StepChecklistRules
{
    protected function steps(): string
    {
        return ExposureAgentsAnalysisStep::class;
    }
}
