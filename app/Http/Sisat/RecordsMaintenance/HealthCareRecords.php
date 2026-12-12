<?php

namespace App\Http\Sisat\RecordsMaintenance;

use App\Enums\HealthCareRecordsStep;
use App\Http\Sisat\EnteredStepChecklistData;

class HealthCareRecords extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return HealthCareRecordsStep::class;
    }
}
