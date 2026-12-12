<?php

namespace App\Http\Requests\Sisat\EmergencyPreparedness;

use App\Enums\EmergencyContingencyPlansStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class EmergencyContingencyPlans extends StepChecklistRules
{
    protected function steps(): string
    {
        return EmergencyContingencyPlansStep::class;
    }
}
