<?php

namespace App\Http\Requests\Sisat\InformationAnalysis;

use App\Enums\ExposureGroupsIdentificationStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class ExposureGroupsIdentification extends StepChecklistRules
{
    protected function steps(): string
    {
        return ExposureGroupsIdentificationStep::class;
    }

    protected function itemsAreEntered(): bool
    {
        return true;
    }
}
