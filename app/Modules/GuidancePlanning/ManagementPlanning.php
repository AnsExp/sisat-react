<?php

namespace App\Modules\GuidancePlanning;

use App\Enums\ManagementPlanningStatus;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Modules\ActivityItem;

class ManagementPlanning implements ActivityItem
{
    public function calculate(Company $company, SisatActivity $activity)
    {
        $total = $activity->results()->where('company_id', $company->id)->count();

        // Without changes (methods, machinery, staff…) to plan there is nothing pending: it complies.
        if ($total === 0) {
            return 1;
        }

        $authorized = $activity->results()
            ->where('company_id', $company->id)
            ->where('data->status', ManagementPlanningStatus::AUTHORIZED->value)
            ->count();

        return $authorized / $total;
    }
}
