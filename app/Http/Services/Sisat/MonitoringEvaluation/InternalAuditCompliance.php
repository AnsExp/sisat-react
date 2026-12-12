<?php

namespace App\Http\Services\Sisat\MonitoringEvaluation;

use App\Enums\InternalAuditComplianceStep;
use App\Http\Services\Sisat\StepChecklistResult;

class InternalAuditCompliance extends StepChecklistResult
{
    protected function steps(): string
    {
        return InternalAuditComplianceStep::class;
    }
}
