<?php

namespace App\Http\Services\Sisat\WorkplaceAccidents;

use App\Enums\AccidentInvestigationProcedureStep;
use App\Http\Services\Sisat\IncidentBoardResult;

class AccidentInvestigationProcedure extends IncidentBoardResult
{
    protected function stages(): string
    {
        return AccidentInvestigationProcedureStep::class;
    }
}
