<?php

namespace App\Http\Sisat\InformationAnalysis;

use App\Enums\ExposureGroupsIdentificationStep;
use App\Http\Sisat\EnteredStepChecklistData;

class ExposureGroupsIdentification extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return ExposureGroupsIdentificationStep::class;
    }
}
