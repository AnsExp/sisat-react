<?php

namespace App\Http\Services\Sisat\GuidancePlanning;

use App\Enums\ManagementPlanningStatus;
use App\Http\Services\Sisat\IncidentBoardResult;

class ManagementPlanning extends IncidentBoardResult
{
    protected const TYPE_FIELD = 'type';

    protected function stages(): string
    {
        return ManagementPlanningStatus::class;
    }
}
