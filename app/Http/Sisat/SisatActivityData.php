<?php

namespace App\Http\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Support\Str;

final class SisatActivityData
{
    public static function data(Company $company, SisatModule $module, SisatActivity $activity)
    {
        $moduleClass = Str::pascal($module->slug);
        $activityClass = Str::pascal($activity->slug);
        $class = "App\\Http\\Sisat\\{$moduleClass}\\{$activityClass}";

        if (! class_exists($class)) {
            return [];
        }

        $activityData = new $class;

        if ($activityData instanceof ActivityData) {
            return $activityData->data($company, $module, $activity);
        }

        return [];
    }
}
