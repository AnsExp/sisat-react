<?php

namespace App\Http\Sisat\GuidancePlanning;

use App\Http\Sisat\DiagnosisData;

class MentalDiagnosis extends DiagnosisData
{
    protected function key(): string
    {
        return 'mental_diagnosis';
    }
}
