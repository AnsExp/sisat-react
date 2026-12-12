<?php

namespace App\Modules\WorkplaceAccidents;

use App\Enums\AccidentInvestigationProcedureStep;
use App\Modules\StepChecklistCalculate;

/**
 * Cases with their corrective actions closed ÷ cases.
 */
class AccidentInvestigationProcedure extends StepChecklistCalculate
{
    protected function steps(): string
    {
        return AccidentInvestigationProcedureStep::class;
    }
}
