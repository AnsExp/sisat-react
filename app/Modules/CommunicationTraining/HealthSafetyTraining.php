<?php

namespace App\Modules\CommunicationTraining;

use App\Http\Services\TrainingService;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Modules\ActivityItem;

/**
 * Progress of the training program: executed ÷ programmed until the current
 * month of this year.
 */
class HealthSafetyTraining implements ActivityItem
{
    public function calculate(Company $company, SisatActivity $activity)
    {
        return app(TrainingService::class)->progress($company);
    }
}
