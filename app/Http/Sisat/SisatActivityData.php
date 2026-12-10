<?php

namespace App\Http\Sisat;

use App\Http\Resources\CompanyResource;
use App\Http\Resources\SisatActivityResource;
use App\Http\Resources\SisatModuleResource;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Support\Str;

final class SisatActivityData
{
    /**
     * Props of the page of an activity: the company, the module and the
     * activity, plus the data of its own class,
     * App\Http\Sisat\{Module}\{Activity}, which takes precedence.
     *
     * @return array<string, mixed>
     */
    public static function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $base = [
            'company' => CompanyResource::make($company)->resolve(),
            'module' => SisatModuleResource::make($module)->resolve(),
            'activity' => SisatActivityResource::make($activity)->resolve(),
        ];

        $class = 'App\\Http\\Sisat\\'.Str::pascal($module->slug).'\\'.Str::pascal($activity->slug);

        if (! class_exists($class) || ! is_subclass_of($class, ActivityData::class)) {
            return $base;
        }

        /** @var ActivityData $activityData */
        $activityData = app($class);

        return array_merge($base, $activityData->data($company, $module, $activity));
    }
}
