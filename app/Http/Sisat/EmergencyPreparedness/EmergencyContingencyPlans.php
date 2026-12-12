<?php

namespace App\Http\Sisat\EmergencyPreparedness;

use App\Enums\EmergencyContingencyPlansStep;
use App\Http\Sisat\StepChecklistData;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\Workspace;
use App\Support\StepChecklist;
use Illuminate\Support\Collection;

class EmergencyContingencyPlans extends StepChecklistData
{
    protected function steps(): string
    {
        return EmergencyContingencyPlansStep::class;
    }

    /**
     * One row per workspace of the company; they are registered there.
     */
    protected function rows(Company $company, SisatActivity $activity): Collection
    {
        $workspaces = $company->workspaces()->orderBy('name')->get();
        $records = StepChecklist::recordsFor($activity, $company, 'workspace', $workspaces->pluck('id'));

        return $workspaces->map(fn (Workspace $workspace) => [
            'record' => $records[$workspace->id],
            'name' => $workspace->name,
        ]);
    }
}
