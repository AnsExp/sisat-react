<?php

namespace App\Http\Services\Sisat\InformationAnalysis;

use App\Enums\ExposureAgentsAnalysisStep;
use App\Http\Services\Sisat\StepChecklistResult;

class ExposureAgentsAnalysis extends StepChecklistResult
{
    protected function steps(): string
    {
        return ExposureAgentsAnalysisStep::class;
    }
}
