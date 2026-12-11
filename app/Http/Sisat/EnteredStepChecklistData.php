<?php

namespace App\Http\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatResult;
use App\Support\StepChecklist;
use Illuminate\Support\Collection;

/**
 * Step checklist board whose items the user adds in the activity itself
 * (data.item.name), sorted by name.
 */
abstract class EnteredStepChecklistData extends StepChecklistData
{
    protected function itemsAreEntered(): bool
    {
        return true;
    }

    protected function rows(Company $company, SisatActivity $activity): Collection
    {
        return StepChecklist::enteredItems($activity, $company)
            ->map(fn (SisatResult $record) => ['record' => $record, 'name' => $record->data['item']['name']]);
    }
}
