<?php

namespace App\Http\Services\Sisat\GuidancePlanning;

use App\Http\Services\Sisat\DiagnosisResult;

class GeneralDiagnosis extends DiagnosisResult
{
    protected function key(): string
    {
        return 'general_diagnosis';
    }
}
