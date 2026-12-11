<?php

namespace App\Http\Requests\Sisat\InformationAnalysis;

use App\Enums\OccupationalExamsMatrixStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class OccupationalExamsMatrix extends StepChecklistRules
{
    protected function steps(): string
    {
        return OccupationalExamsMatrixStep::class;
    }
}
