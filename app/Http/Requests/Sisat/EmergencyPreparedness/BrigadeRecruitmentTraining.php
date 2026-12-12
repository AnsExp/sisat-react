<?php

namespace App\Http\Requests\Sisat\EmergencyPreparedness;

use App\Enums\BrigadeRecruitmentTrainingStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class BrigadeRecruitmentTraining extends StepChecklistRules
{
    protected function steps(): string
    {
        return BrigadeRecruitmentTrainingStep::class;
    }

    protected function itemsAreEntered(): bool
    {
        return true;
    }
}
