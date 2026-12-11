<?php

namespace App\Http\Services\Sisat\InformationAnalysis;

use App\Enums\ExposureGroupsIdentificationStep;
use App\Http\Services\Sisat\StepChecklistResult;

class ExposureGroupsIdentification extends StepChecklistResult
{
    protected function steps(): string
    {
        return ExposureGroupsIdentificationStep::class;
    }
}
