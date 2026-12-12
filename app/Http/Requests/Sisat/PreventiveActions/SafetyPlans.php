<?php

namespace App\Http\Requests\Sisat\PreventiveActions;

use App\Enums\SafetyPlansStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class SafetyPlans extends StepChecklistRules
{
    protected function steps(): string
    {
        return SafetyPlansStep::class;
    }

    protected function itemsAreEntered(): bool
    {
        return true;
    }
}
