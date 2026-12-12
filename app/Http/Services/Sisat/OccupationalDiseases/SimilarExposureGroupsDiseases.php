<?php

namespace App\Http\Services\Sisat\OccupationalDiseases;

use App\Enums\SimilarExposureGroupsDiseasesStep;
use App\Http\Services\Sisat\StepChecklistResult;

class SimilarExposureGroupsDiseases extends StepChecklistResult
{
    protected function steps(): string
    {
        return SimilarExposureGroupsDiseasesStep::class;
    }
}
