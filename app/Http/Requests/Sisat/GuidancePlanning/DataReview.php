<?php

namespace App\Http\Requests\Sisat\GuidancePlanning;

use App\Enums\WorkIncidentStatus;
use App\Enums\WorkIncidentType;
use App\Http\Requests\Sisat\IncidentBoardRules;

class DataReview extends IncidentBoardRules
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
