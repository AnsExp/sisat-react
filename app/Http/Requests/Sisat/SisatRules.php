<?php

namespace App\Http\Requests\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Http\Request;

interface SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array;
}
