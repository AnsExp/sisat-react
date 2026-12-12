<?php

namespace App\Http\Requests\Sisat\RecordsMaintenance;

use App\Enums\OccupationalExposureRecordsStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class OccupationalExposureRecords extends StepChecklistRules
{
    protected function steps(): string
    {
        return OccupationalExposureRecordsStep::class;
    }
}
