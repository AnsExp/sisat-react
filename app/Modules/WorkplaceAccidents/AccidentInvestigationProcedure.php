<?php

namespace App\Modules\WorkplaceAccidents;

use App\Enums\AccidentInvestigationProcedureStep;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatResult;
use App\Modules\StepChecklistCalculate;
use App\Support\AccidentClosure;

/**
 * Closed cases ÷ cases. A case is closed when its corrective actions are
 * closed or when it was closed early with a reason; the erroneous ones do
 * not count at all. Without accidents or incidents it complies.
 */
class AccidentInvestigationProcedure extends StepChecklistCalculate
{
    protected function steps(): string
    {
        return AccidentInvestigationProcedureStep::class;
    }

    protected function whenEmpty(): float
    {
        return 1;
    }

    public function calculate(Company $company, SisatActivity $activity)
    {
        $cases = $activity->results()
            ->where('company_id', $company->id)
            ->get()
            ->filter(fn (SisatResult $case) => array_key_exists('status', $case->data ?? []))
            ->map(fn (SisatResult $case) => new AccidentClosure($case))
            ->filter(fn (AccidentClosure $closure) => $closure->counts());

        if ($cases->isEmpty()) {
            return $this->whenEmpty();
        }

        return $cases->filter(fn (AccidentClosure $closure) => $closure->isClosed())->count() / $cases->count();
    }
}
