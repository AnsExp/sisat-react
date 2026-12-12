<?php

namespace App\Http\Requests\Sisat\RecordsMaintenance;

use App\Enums\HealthCareRecordsStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class HealthCareRecords extends StepChecklistRules
{
    protected function steps(): string
    {
        return HealthCareRecordsStep::class;
    }

    protected function itemsAreEntered(): bool
    {
        return true;
    }
}
