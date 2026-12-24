<?php

namespace App\Http\Services\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;

/**
 * Saves the record of an employee in a "workers" board. An employee has a
 * single record: when it already had one, the previous one moves to
 * data.history. Each activity extends it in
 * App\Http\Services\Sisat\{Module}\{Activity}.
 */
class WorkersBoardResult implements StoresActivityResult
{
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        $config = Board::config($activity, 'workers');
        $employeeId = (int) $validated['employee']['id'];

        $record = Board::records($activity, $company)
            ->first(fn (SisatResult $record) => (int) ($record->data['employee']['id'] ?? 0) === $employeeId);

        $document = isset($validated['document']) ? store_document($validated['document'], $company) : null;

        $data = Board::stamp() + [
            'employee' => ['id' => $employeeId],
            'state' => $validated['state'],
            'date' => $validated['date'],
            'fields' => array_intersect_key($validated['fields'] ?? [], $config['fields']),
            'notes' => $validated['notes'] ?? null,
            'document' => $document?->reference(),
        ];

        $previous = $record?->data;
        $history = $previous['history'] ?? [];

        if ($previous !== null) {
            unset($previous['history']);
            $history[] = $previous;
        }

        $data['history'] = $history;

        if ($record !== null) {
            $record->update(['data' => $data]);
        } else {
            $record = $activity->results()->create(['company_id' => $company->id, 'data' => $data]);
        }

        if ($document !== null) {
            $record->documents()->attach($document);
        }

        return $record;
    }
}
