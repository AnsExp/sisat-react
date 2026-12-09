<?php

namespace App\Http\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;

interface ActivityData
{
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array;
}
