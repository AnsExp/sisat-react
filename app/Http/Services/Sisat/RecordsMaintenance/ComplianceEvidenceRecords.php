<?php

namespace App\Http\Services\Sisat\RecordsMaintenance;

use App\Enums\ComplianceEvidenceRecordsStep;
use App\Http\Services\Sisat\StepChecklistResult;

class ComplianceEvidenceRecords extends StepChecklistResult
{
    protected function steps(): string
    {
        return ComplianceEvidenceRecordsStep::class;
    }
}
