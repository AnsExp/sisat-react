<?php

namespace App\Http\Services\Sisat\RecordsMaintenance;

use App\Enums\OccupationalExposureRecordsStep;
use App\Http\Services\Sisat\StepChecklistResult;

class OccupationalExposureRecords extends StepChecklistResult
{
    protected function steps(): string
    {
        return OccupationalExposureRecordsStep::class;
    }
}
