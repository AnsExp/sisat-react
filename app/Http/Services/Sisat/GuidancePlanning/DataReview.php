<?php

namespace App\Http\Services\Sisat\GuidancePlanning;

use App\Enums\WorkIncidentStatus;
use App\Http\Services\Sisat\IncidentBoardResult;

class DataReview extends IncidentBoardResult
{
    protected function stages(): string
    {
        return WorkIncidentStatus::class;
    }
}
