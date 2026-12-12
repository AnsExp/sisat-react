<?php

namespace App\Http\Services\Sisat\RecordsMaintenance;

use App\Enums\HealthCareRecordsStep;
use App\Http\Services\Sisat\StepChecklistResult;

class HealthCareRecords extends StepChecklistResult
{
    protected function steps(): string
    {
        return HealthCareRecordsStep::class;
    }
}
