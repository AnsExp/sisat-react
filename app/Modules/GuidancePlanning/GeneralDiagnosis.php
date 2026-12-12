<?php

namespace App\Modules\GuidancePlanning;

use App\Modules\DiagnosisCalculate;

class GeneralDiagnosis extends DiagnosisCalculate
{
    protected function key(): string
    {
        return 'general_diagnosis';
    }
}
