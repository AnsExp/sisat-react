<?php

namespace App\Http\Services\Sisat\EmergencyPreparedness;

use App\Enums\EmergencyContingencyPlansStep;
use App\Http\Services\Sisat\StepChecklistResult;

class EmergencyContingencyPlans extends StepChecklistResult
{
    protected function steps(): string
    {
        return EmergencyContingencyPlansStep::class;
    }
}
