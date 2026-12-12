<?php

namespace App\Modules\GuidancePlanning;

use App\Modules\DiagnosisCalculate;

class MentalDiagnosis extends DiagnosisCalculate
{
    protected function key(): string
    {
        return 'mental_diagnosis';
    }
}
