<?php

namespace App\Http\Services\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;

/**
 * Stores the result of one SISAT activity. Implemented by
 * App\Http\Services\Sisat\{Module}\{Activity}.
 */
interface StoresActivityResult
{
    /**
     * @param  array<string, mixed>  $validated  Only the data validated by the activity rules.
     */
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult;
}
