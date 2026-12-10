<?php

namespace App\Http\Requests\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;

interface SisatRules
{
    public function rules(Company $company, SisatModule $module, SisatActivity $activity): array;
}
