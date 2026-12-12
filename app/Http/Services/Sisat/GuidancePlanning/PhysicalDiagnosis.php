<?php

namespace App\Http\Services\Sisat\GuidancePlanning;

use App\Http\Services\Sisat\DiagnosisResult;

class PhysicalDiagnosis extends DiagnosisResult
{
    protected function key(): string
    {
        return 'physical_diagnosis';
    }
}
