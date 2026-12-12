<?php

namespace App\Http\Sisat\MonitoringEvaluation;

use App\Enums\InternalAuditComplianceStep;
use App\Http\Sisat\StepChecklistData;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Modules\ModuleChecker;
use App\Support\StepChecklist;
use Illuminate\Support\Collection;

class InternalAuditCompliance extends StepChecklistData
{
    protected function steps(): string
    {
        return InternalAuditComplianceStep::class;
    }

    /**
     * One row per SISAT component with activities that apply to the company.
     */
    protected function rows(Company $company, SisatActivity $activity): Collection
    {
        $modules = SisatModule::with('activities')
            ->orderBy('id')
            ->get()
            ->filter(fn (SisatModule $module) => ModuleChecker::activitiesForModule($company, $module)->isNotEmpty())
            ->values();
        $records = StepChecklist::recordsFor($activity, $company, 'module', $modules->pluck('id'));

        return $modules->map(fn (SisatModule $module) => [
            'record' => $records[$module->id],
            'name' => $module->name,
        ]);
    }
}
