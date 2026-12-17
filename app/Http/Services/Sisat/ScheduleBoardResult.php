<?php

namespace App\Http\Services\Sisat;

use App\Enums\VerificationOutcome;
use App\Enums\VerificationState;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use App\Support\ControlSystemSchedule;
use Illuminate\Validation\ValidationException;

/**
 * Saves the changes of a "schedule" board (see ScheduleBoardRules), one
 * record per item with the format of ControlSystemSchedule. Each activity
 * extends it in App\Http\Services\Sisat\{Module}\{Activity}.
 */
class ScheduleBoardResult implements StoresActivityResult
{
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        if ($validated['step'] === 'store') {
            return $activity->results()->create([
                'company_id' => $company->id,
                'data' => [
                    'system' => [
                        'name' => trim($validated['name']),
                        'frequency' => (int) $validated['frequency'],
                        'start' => $validated['start'],
                    ],
                    'verifications' => [],
                ],
            ]);
        }

        $record = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail($validated['result']['id']);

        match ($validated['step']) {
            'verify' => $this->verify($record, $validated),
            'unverify' => $this->unverify($record, $validated['month']),
            'delete' => $record->delete(),
        };

        return $record;
    }

    /**
     * Only a programmed month that already arrived and has no verification
     * can be verified.
     *
     * @param  array<string, mixed>  $validated
     */
    private function verify(SisatResult $record, array $validated): void
    {
        $month = $validated['month'];
        $state = (new ControlSystemSchedule($record))->state($month);

        if (! in_array($state, [VerificationState::LATE, VerificationState::DUE], true)) {
            throw ValidationException::withMessages([
                'month' => $state === VerificationState::DONE
                    ? 'La verificación de este mes ya fue registrada.'
                    : 'Este mes no tiene una verificación que se pueda registrar.',
            ]);
        }

        $document = isset($validated['document']) ? store_document($validated['document']) : null;

        if ($document !== null) {
            $record->documents()->create($document);
        }

        $data = $record->data;
        $data['verifications'][$month] = Board::stamp() + [
            'date' => $validated['date'],
            'outcome' => $validated['outcome'],
            'findings' => $validated['outcome'] === VerificationOutcome::NONCONFORMING->value ? $validated['findings'] : null,
            'document' => $document,
        ];
        $record->update(['data' => $data]);
    }

    /**
     * The month becomes pending again. Its evidence is removed too, so the
     * same file can be attached when it is registered again.
     */
    private function unverify(SisatResult $record, string $month): void
    {
        $data = $record->data;
        $sha256 = $data['verifications'][$month]['document']['sha256'] ?? null;

        if ($sha256 !== null) {
            $record->documents()->where('sha256', $sha256)->get()->each->delete();
        }

        unset($data['verifications'][$month]);
        $record->update(['data' => $data]);
    }
}
