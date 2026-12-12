<?php

namespace App\Http\Sisat\RecordsMaintenance;

use App\Enums\ComplianceEvidenceRecordsStep;
use App\Http\Sisat\EnteredStepChecklistData;

class ComplianceEvidenceRecords extends EnteredStepChecklistData
{
    protected function steps(): string
    {
        return ComplianceEvidenceRecordsStep::class;
    }
}
