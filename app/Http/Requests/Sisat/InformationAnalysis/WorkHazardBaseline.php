<?php

namespace App\Http\Requests\Sisat\InformationAnalysis;

use App\Enums\WorkHazardBaselineStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class WorkHazardBaseline extends StepChecklistRules
{
    protected function steps(): string
    {
        return WorkHazardBaselineStep::class;
    }
}
