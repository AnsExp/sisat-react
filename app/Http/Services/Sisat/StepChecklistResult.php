<?php

namespace App\Http\Services\Sisat;

use App\Enums\Concerns\StepFlow;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\StepChecklist;
use Illuminate\Validation\ValidationException;

/**
 * Saves the changes of a step checklist board (see StepChecklistRules).
 * Each activity extends it in App\Http\Services\Sisat\{Module}\{Activity}.
 */
abstract class StepChecklistResult implements StoresActivityResult
{
    /**
     * @return class-string<StepFlow>
     */
    abstract protected function steps(): string;

    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        if ($validated['step'] === 'store') {
            return $activity->results()->create([
                'company_id' => $company->id,
                'data' => [
                    'item' => ['name' => trim($validated['name'])],
                    'status' => null,
                    'stages' => [],
                ],
            ]);
        }

        $record = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail($validated['result']['id']);

        return match ($validated['step']) {
            'toggle' => $this->toggle($record, $validated),
            'evidence' => $this->attachEvidence($record, $validated),
            'delete' => $this->delete($record),
        };
    }

    /**
     * Steps are checked in order and unchecked from the last one.
     *
     * @param  array<string, mixed>  $validated
     */
    private function toggle(SisatResult $record, array $validated): SisatResult
    {
        $step = $this->steps()::from($validated['stage']);

        if (! (new StepChecklist($record, $this->steps()))->toggle($step, (bool) $validated['checked'])) {
            throw ValidationException::withMessages([
                'stage' => 'Los pasos se marcan en orden y se desmarcan desde el último.',
            ]);
        }

        return $record;
    }

    /**
     * Saves the document as a document of the record and lists it in
     * data.evidences with the step it proves.
     *
     * @param  array<string, mixed>  $validated
     */
    private function attachEvidence(SisatResult $record, array $validated): SisatResult
    {
        $document = store_document($validated['document'], $record->company);
        $record->documents()->attach($document);

        $data = $record->data;
        $data['evidences'][] = [...$document->reference(), 'step' => $validated['stage']];
        $record->update(['data' => $data]);

        return $record;
    }

    /**
     * Only the items entered in the activity can be removed: the ones that
     * come from another module are removed there.
     */
    private function delete(SisatResult $record): SisatResult
    {
        if (! isset($record->data['item']['name'])) {
            throw ValidationException::withMessages(['result.id' => 'Este ítem no se puede eliminar aquí.']);
        }

        $record->delete();

        return $record;
    }
}
