<?php

namespace App\Http\Sisat\GuidancePlanning;

use App\Http\Resources\CompanyResource;
use App\Http\Resources\MappedProcessResource;
use App\Http\Resources\SisatActivityResource;
use App\Http\Resources\SisatModuleResource;
use App\Http\Sisat\ActivityData;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use Inertia\Inertia;

class ProcessMapping implements ActivityData
{
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            'company' => CompanyResource::make($company)->resolve(),
            'module' => SisatModuleResource::make($module)->resolve(),
            'activity' => SisatActivityResource::make($activity)->resolve(),
            'can_export' => true,
            'pagination' => Inertia::defer(function () use ($activity, $company) {
                return MappedProcessResource::collection(
                    SisatResult::where('sisat_activity_id', $activity->id)
                        ->where('company_id', $company->id)
                        ->orderBy('id')
                        ->paginate(perPage: (int) config('app.page_limit', 15))
                );
            }),
        ];
    }
}
