<?php

namespace App\Http\Requests\Sisat\WorkplaceAccidents;

use App\Enums\AccidentInvestigationProcedureStep;
use App\Enums\AccidentInvestigationProcedureType;
use App\Http\Requests\Sisat\IncidentBoardRules;

class AccidentInvestigationProcedure extends IncidentBoardRules
{
    protected function stages(): string
    {
        return AccidentInvestigationProcedureStep::class;
    }

    protected function types(): string
    {
        return AccidentInvestigationProcedureType::class;
    }
}
