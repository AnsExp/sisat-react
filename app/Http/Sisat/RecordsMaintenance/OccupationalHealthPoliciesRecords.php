<?php

namespace App\Http\Sisat\RecordsMaintenance;

use App\Enums\OccupationalHealthPoliciesRecordsStep;
use App\Http\Sisat\EnteredStepChecklistData;

class OccupationalHealthPoliciesRecords extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return OccupationalHealthPoliciesRecordsStep::class;
    }
}
