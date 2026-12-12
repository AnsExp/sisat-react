<?php

namespace App\Http\Sisat\GuidancePlanning;

use App\Http\Sisat\DiagnosisData;

class PhysicalDiagnosis extends DiagnosisData
{
    protected function key(): string
    {
        return 'physical_diagnosis';
    }
}
