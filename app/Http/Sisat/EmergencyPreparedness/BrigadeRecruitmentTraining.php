<?php

namespace App\Http\Sisat\EmergencyPreparedness;

use App\Enums\BrigadeRecruitmentTrainingStep;
use App\Http\Sisat\EnteredStepChecklistData;

class BrigadeRecruitmentTraining extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return BrigadeRecruitmentTrainingStep::class;
    }
}
