<?php

namespace App\Http\Services\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;

/**
 * Saves the changes of a "program" board (see ProgramBoardRules). Each
 * activity extends it in App\Http\Services\Sisat\{Module}\{Activity}.
 */
class ProgramBoardResult implements StoresActivityResult
{
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        if ($validated['step'] === 'store') {
            return $activity->results()->create([
                'company_id' => $company->id,
                'data' => [
                    'activity' => ['name' => trim($validated['name'])],
                    'year' => (int) $validated['year'],
                    'month' => (int) $validated['month'],
                    'invited' => (int) $validated['invited'],
                    'execution' => null,
                ],
            ]);
        }

        $item = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail($validated['result']['id']);

        if ($validated['step'] === 'delete') {
            $item->delete();

            return $item;
        }

        $document = isset($validated['document']) ? store_document($validated['document']) : null;

        $data = $item->data;
        $data['execution'] = Board::stamp() + [
            'date' => $validated['date'],
            'participants' => (int) $validated['participants'],
            'invited' => $data['invited'],
            'document' => $document,
        ];

        // Only the boards of trainings validate these fields.
        if (isset($validated['modality'])) {
            $data['execution'] += [
                'modality' => $validated['modality'],
                'evaluated' => (int) $validated['evaluated'],
                'approved' => (int) $validated['approved'],
            ];
        }

        $item->update(['data' => $data]);

        if ($document !== null) {
            $item->documents()->create($document);
        }

        return $item;
    }
}
