<?php

namespace App\Http\Services\Sisat\PreventiveActions;

use App\Enums\SafetyPlansStep;
use App\Http\Services\Sisat\StepChecklistResult;

class SafetyPlans extends StepChecklistResult
{
    protected function steps(): string
    {
        return SafetyPlansStep::class;
    }
}
