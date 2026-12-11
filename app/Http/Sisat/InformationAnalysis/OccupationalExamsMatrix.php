<?php

namespace App\Http\Sisat\InformationAnalysis;

use App\Enums\OccupationalExamsMatrixStep;
use App\Http\Sisat\StepChecklistData;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\Workspace;
use App\Support\StepChecklist;
use Illuminate\Support\Collection;

/**
 * One row per workspace of the company; the workspaces are registered in
 * the company, not here.
 */
class OccupationalExamsMatrix extends StepChecklistData
{
    protected function steps(): string
    {
        return OccupationalExamsMatrixStep::class;
    }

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
