<?php

namespace App\Http\Sisat;

use App\Models\Company;
use App\Models\SisatModule;

interface ModuleData
{
    public function data(Company $company, SisatModule $module): array;
}
