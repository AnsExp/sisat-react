<?php

namespace App\Http\Services\Sisat\PreventiveActions;

use App\Enums\ControlMeasureState;
use App\Http\Services\Sisat\StoresActivityResult;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;

/**
 * Saves the control measures, one per record:
 *
 *   data = [
 *     'measure' => ['hazard', 'level', 'hierarchy', 'measure', 'owner', 'due' => Y-m-d],
 *     'state'   => ControlMeasureState,
 *     'states'  => ['{state}' => ['at' => ISO8601, 'user_id' => …]],
 *   ]
 */
class HierarchyRiskControls implements StoresActivityResult
{
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        if ($validated['step'] === 'store') {
            $state = ControlMeasureState::PLANNED->value;

            return $activity->results()->create([
                'company_id' => $company->id,
                'data' => [
                    'measure' => [
                        'hazard' => trim($validated['hazard']),
                        'level' => $validated['level'],
                        'hierarchy' => $validated['hierarchy'],
                        'measure' => trim($validated['measure']),
                        'owner' => trim($validated['owner']),
                        'due' => $validated['due'],
                    ],
                    'state' => $state,
                    'states' => [$state => Board::stamp()],
                ],
            ]);
        }

        $record = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail($validated['result']['id']);

        if ($validated['step'] === 'delete') {
            $record->delete();

            return $record;
        }

        // Repeating the current state must not move the date it was reached.
        if ($record->data['state'] !== $validated['state']) {
            $data = $record->data;
            $data['state'] = $validated['state'];
            $data['states'][$validated['state']] = Board::stamp();
            $record->update(['data' => $data]);
        }

        return $record;
    }
}
