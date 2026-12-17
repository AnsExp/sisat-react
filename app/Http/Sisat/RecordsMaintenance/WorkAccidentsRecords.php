<?php

namespace App\Http\Sisat\RecordsMaintenance;

use App\Http\Sisat\RegisteredCasesData;
use App\Models\SisatResult;
use App\Support\AccidentNotice;

class WorkAccidentsRecords extends RegisteredCasesData
{
    protected function sourceActivity(): string
    {
        return 'accident-investigation-procedure';
    }

    /**
     * The incidents are not work accidents, nor the cases closed as not
     * applicable or erroneous.
     */
    protected function mustBeRegistered(SisatResult $case): bool
    {
        return (new AccidentNotice($case))->isRequired();
    }
}
