<?php

namespace App\Http\Requests\Sisat\OccupationalDiseases;

use App\Enums\SimilarExposureGroupsDiseasesStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class SimilarExposureGroupsDiseases extends StepChecklistRules
{
    protected function steps(): string
    {
        return SimilarExposureGroupsDiseasesStep::class;
    }
}
