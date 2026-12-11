<?php

namespace App\Http\Services\Sisat\InformationAnalysis;

use App\Enums\WorkHazardBaselineStep;
use App\Http\Services\Sisat\StepChecklistResult;

class WorkHazardBaseline extends StepChecklistResult
{
    protected function steps(): string
    {
        return WorkHazardBaselineStep::class;
    }
}
