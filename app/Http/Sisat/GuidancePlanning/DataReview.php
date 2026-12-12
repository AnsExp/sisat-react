<?php

namespace App\Http\Sisat\GuidancePlanning;

use App\Enums\WorkIncidentStatus;
use App\Enums\WorkIncidentType;
use App\Http\Sisat\IncidentBoardData;

class DataReview extends IncidentBoardData
{
    protected function stages(): string
    {
        return WorkIncidentStatus::class;
    }

    protected function types(): string
    {
        return WorkIncidentType::class;
    }
}
