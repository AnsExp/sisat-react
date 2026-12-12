<?php

namespace App\Http\Services\Sisat\GuidancePlanning;

use App\Http\Services\Sisat\DiagnosisResult;

class MentalDiagnosis extends DiagnosisResult
{
    protected function key(): string
    {
        return 'mental_diagnosis';
    }
}
