<?php

namespace App\Modules\GuidancePlanning;

use App\Modules\DiagnosisCalculate;

class PhysicalDiagnosis extends DiagnosisCalculate
{
    protected function key(): string
    {
        return 'physical_diagnosis';
    }
}
