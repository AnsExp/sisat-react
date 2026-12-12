<?php

namespace App\Http\Services\Sisat;

use App\Enums\Concerns\CaseFlow;
use App\Models\SisatActivity;

/**
 * Cases of a board of incidents (see IncidentBoardRules): a board of cases
 * whose stages are an enum instead of configuration. Each activity extends
 * it in App\Http\Services\Sisat\{Module}\{Activity}.
 */
abstract class IncidentBoardResult extends CaseBoardResult
{
    protected const TYPE_FIELD = 'work_incident';

    /**
     * @return class-string<CaseFlow>
     */
    abstract protected function stages(): string;

    protected function stageValues(SisatActivity $activity): array
    {
        return array_column($this->stages()::cases(), 'value');
    }
}
