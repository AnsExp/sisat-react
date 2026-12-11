<?php

namespace App\Http\Services\Sisat\InformationAnalysis;

use App\Enums\OccupationalExamsMatrixStep;
use App\Http\Services\Sisat\StepChecklistResult;

class OccupationalExamsMatrix extends StepChecklistResult
{
    protected function steps(): string
    {
        return OccupationalExamsMatrixStep::class;
    }
}
