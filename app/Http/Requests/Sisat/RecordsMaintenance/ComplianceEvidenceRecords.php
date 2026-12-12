<?php

namespace App\Http\Requests\Sisat\RecordsMaintenance;

use App\Enums\ComplianceEvidenceRecordsStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class ComplianceEvidenceRecords extends StepChecklistRules
{
    protected function steps(): string
    {
        return ComplianceEvidenceRecordsStep::class;
    }

    protected function itemsAreEntered(): bool
    {
        return true;
    }
}
