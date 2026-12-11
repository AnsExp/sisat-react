<?php

namespace App\Http\Sisat\InformationAnalysis;

use App\Enums\ExposureAgentsAnalysisStep;
use App\Http\Sisat\StepChecklistData;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatResult;
use App\Support\StepChecklist;
use Illuminate\Support\Collection;

/**
 * One row per GES registered in the "exposure groups identification"
 * activity (2.3.b); the GES are added and removed there.
 */
class ExposureAgentsAnalysis extends StepChecklistData
{
    protected function steps(): string
    {
        return ExposureAgentsAnalysisStep::class;
    }

    protected function rows(Company $company, SisatActivity $activity): Collection
    {
        $exposureGroups = StepChecklist::enteredItemsOf('exposure-groups-identification', $company);
        $records = StepChecklist::recordsFor($activity, $company, 'ges', $exposureGroups->pluck('id'));

        return $exposureGroups->map(fn (SisatResult $exposureGroup) => [
            'record' => $records[$exposureGroup->id],
            'name' => $exposureGroup->data['item']['name'],
        ]);
    }
}
