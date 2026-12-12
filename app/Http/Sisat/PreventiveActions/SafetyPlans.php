<?php

namespace App\Http\Sisat\PreventiveActions;

use App\Enums\SafetyPlansStep;
use App\Http\Sisat\EnteredStepChecklistData;

class SafetyPlans extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return SafetyPlansStep::class;
    }
}
