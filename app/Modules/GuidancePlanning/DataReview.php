<?php

namespace App\Modules\GuidancePlanning;

use App\Enums\WorkIncidentStatus;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Modules\ActivityItem;

class DataReview implements ActivityItem
{
    public function calculate(Company $company, SisatActivity $activity)
    {
        $total = $activity->results()->where('company_id', $company->id)->count();

        // Without events (accidents, diseases) to review there is nothing pending: it complies.
        if ($total === 0) {
            return 1;
        }

        $totalanAlized = $activity->results()
            ->where('company_id', $company->id)
            ->where('data->status', WorkIncidentStatus::ANALYZED->value)
            ->count();

        return $totalanAlized / $total;
    }
}
