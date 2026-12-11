<?php

namespace App\Http\Sisat\InformationAnalysis;

use App\Enums\WorkHazardBaselineStep;
use App\Http\Sisat\StepChecklistData;
use App\Models\Company;
use App\Models\Position;
use App\Models\SisatActivity;
use App\Models\Workspace;
use App\Support\StepChecklist;
use Illuminate\Support\Collection;

/**
 * One row per position of the company, grouped by workspace; the positions
 * are registered in the company, not here.
 */
class WorkHazardBaseline extends StepChecklistData
{
    protected function steps(): string
    {
        return WorkHazardBaselineStep::class;
    }

    protected function rows(Company $company, SisatActivity $activity): Collection
    {
        $workspaces = $company->workspaces()
            ->with(['positions' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();
        $records = StepChecklist::recordsFor($activity, $company, 'position', $workspaces->flatMap->positions->pluck('id'));

        return $workspaces->flatMap(fn (Workspace $workspace) => $workspace->positions->map(fn (Position $position) => [
            'record' => $records[$position->id],
            'name' => $position->name,
            'group' => $workspace->name,
        ]))->values();
    }
}
