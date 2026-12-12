<?php

namespace App\Http\Sisat\GuidancePlanning;

use App\Http\Sisat\DiagnosisData;

class GeneralDiagnosis extends DiagnosisData
{
    protected function key(): string
    {
        return 'general_diagnosis';
    }
}
