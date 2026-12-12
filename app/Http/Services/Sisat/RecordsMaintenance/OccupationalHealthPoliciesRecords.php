<?php

namespace App\Http\Services\Sisat\RecordsMaintenance;

use App\Enums\OccupationalHealthPoliciesRecordsStep;
use App\Http\Services\Sisat\StepChecklistResult;

class OccupationalHealthPoliciesRecords extends StepChecklistResult
{
    protected function steps(): string
    {
        return OccupationalHealthPoliciesRecordsStep::class;
    }
}
