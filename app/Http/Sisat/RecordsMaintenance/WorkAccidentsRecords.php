<?php

namespace App\Http\Sisat\RecordsMaintenance;

use App\Enums\AccidentInvestigationProcedureType;
use App\Http\Sisat\RegisteredCasesData;
use App\Models\SisatResult;

class WorkAccidentsRecords extends RegisteredCasesData
{
    protected function sourceActivity(): string
    {
        return 'accident-investigation-procedure';
    }

    /**
     * The incidents are not work accidents.
     */
    protected function mustBeRegistered(SisatResult $case): bool
    {
        return AccidentInvestigationProcedureType::tryFrom($case->data['work_incident'] ?? '')?->isAccident() ?? false;
    }
}
