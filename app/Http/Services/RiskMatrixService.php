<?php

namespace App\Http\Services;

use App\Models\Company;
use App\Models\Hazard;
use App\Models\RiskMatrix;
use Illuminate\Support\Facades\DB;

/**
 * Versions of the risk matrix of a company and their hazards.
 */
class RiskMatrixService
{
    /**
     * Creates a version of the matrix. With copy_hazards, it starts with a
     * copy of the hazards of the latest version, which stays untouched.
     *
     * @param  array{version: string, evaluated_on: string, review_on?: string|null, notes?: string|null, copy_hazards?: bool}  $validated
     */
    public function store(Company $company, array $validated): RiskMatrix
    {
        return DB::transaction(function () use ($company, $validated) {
            $latest = RiskMatrix::latestOf($company);

            $matrix = $company->riskMatrices()->create([
                'version' => $validated['version'],
                'evaluated_on' => $validated['evaluated_on'],
                'review_on' => $validated['review_on'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if (($validated['copy_hazards'] ?? false) && $latest !== null) {
                $latest->hazards()->each(
                    fn (Hazard $hazard) => $hazard->replicate()->fill(['risk_matrix_id' => $matrix->id])->save()
                );
            }

            return $matrix;
        });
    }

    /**
     * @param  array{version: string, evaluated_on: string, review_on?: string|null, notes?: string|null}  $validated
     */
    public function update(RiskMatrix $matrix, array $validated): RiskMatrix
    {
        $matrix->update([
            'version' => $validated['version'],
            'evaluated_on' => $validated['evaluated_on'],
            'review_on' => $validated['review_on'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return $matrix;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function storeHazard(RiskMatrix $matrix, array $validated): Hazard
    {
        return $matrix->hazards()->create($this->hazardAttributes($validated));
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateHazard(Hazard $hazard, array $validated): Hazard
    {
        $hazard->update($this->hazardAttributes($validated));

        return $hazard;
    }

    /**
     * Every field of the form, so a field left empty is cleared.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function hazardAttributes(array $validated): array
    {
        return [
            'workspace_id' => $validated['workspace_id'] ?? null,
            'position_id' => $validated['position_id'] ?? null,
            'process' => $validated['process'] ?? null,
            'hazard_type' => $validated['hazard_type'],
            'risk_factor' => $validated['risk_factor'],
            'description' => $validated['description'],
            'exposed_workers' => $validated['exposed_workers'],
            'probability' => $validated['probability'],
            'consequence' => $validated['consequence'],
            'controls' => array_values($validated['controls'] ?? []) ?: null,
            'responsible' => $validated['responsible'] ?? null,
            'target_date' => $validated['target_date'] ?? null,
            'status' => $validated['status'],
        ];
    }
}
