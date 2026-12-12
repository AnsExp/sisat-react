<?php

namespace App\Http\Sisat\RecordsMaintenance;

use App\Http\Sisat\RegisteredCasesData;

class OccupationalDiseasesRecords extends RegisteredCasesData
{
    protected function sourceActivity(): string
    {
        return 'occupational-disease-investigation';
    }
}
