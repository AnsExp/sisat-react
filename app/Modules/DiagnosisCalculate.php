<?php

namespace App\Modules;

use App\Models\Company;
use App\Models\SisatActivity;
use Illuminate\Database\Eloquent\Builder;

/**
 * Avance de una actividad de diagnóstico: trabajadores con un documento del
 * diagnóstico subido hace un año o menos ÷ total de trabajadores. Cada
 * actividad extiende esta clase en App\Modules\{Modulo}\{Actividad}.
 */
abstract class DiagnosisCalculate implements ActivityItem
{
    /**
     * Key de los documentos del diagnóstico.
     */
    abstract protected function key(): string;

    public function calculate(Company $company, SisatActivity $activity)
    {
        $total = $company->employees()->working()->count();

        if ($total === 0) {
            return 0;
        }

        $diagnosed = $company->employees()
            ->working()
            ->whereHas('documents', fn (Builder $query) => $query->currentDiagnosis($this->key()))
            ->count();

        return $diagnosed / $total;
    }
}
