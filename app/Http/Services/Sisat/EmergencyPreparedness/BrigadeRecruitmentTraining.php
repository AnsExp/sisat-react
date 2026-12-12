<?php

namespace App\Http\Services\Sisat\EmergencyPreparedness;

use App\Enums\BrigadeRecruitmentTrainingStep;
use App\Http\Services\Sisat\StepChecklistResult;

class BrigadeRecruitmentTraining extends StepChecklistResult
{
    protected function steps(): string
    {
        return BrigadeRecruitmentTrainingStep::class;
    }
}
