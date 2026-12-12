<?php

namespace App\Http\Requests\Sisat\MonitoringEvaluation;

use App\Enums\InternalAuditComplianceStep;
use App\Http\Requests\Sisat\StepChecklistRules;

class InternalAuditCompliance extends StepChecklistRules
{
    protected function steps(): string
    {
        return InternalAuditComplianceStep::class;
    }
}
