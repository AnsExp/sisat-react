<?php

namespace App\Http\Services\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;

/**
 * Saves the diagnosis of an employee as one of their documents. Each activity
 * extends it in App\Http\Services\Sisat\{Module}\{Activity}.
 */
abstract class DiagnosisResult implements StoresActivityResult
{
    /**
     * Key of the documents of the diagnosis.
     */
    abstract protected function key(): string;

    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        $employee = $company->employees()->findOrFail($validated['employee']['id']);
        $document = store_document($validated['document']);
        $employee->documents()->create([
            'key' => $this->key(),
            ...$document,
        ]);

        return SisatResult::make();
    }
}
