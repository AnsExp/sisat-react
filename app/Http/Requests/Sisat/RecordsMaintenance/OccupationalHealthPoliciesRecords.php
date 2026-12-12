<?php

namespace App\Http\Requests\Sisat\RecordsMaintenance;

use App\Enums\OccupationalHealthPoliciesRecordsStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class OccupationalHealthPoliciesRecords extends StepChecklistRules
{
    protected function steps(): string
    {
        return OccupationalHealthPoliciesRecordsStep::class;
    }

    protected function itemsAreEntered(): bool
    {
        return true;
    }
}
