<?php

namespace App\Http\Services\Sisat;

use App\Enums\Concerns\CaseFlow;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use Illuminate\Http\UploadedFile;

/**
 * Cases of a board of incidents (see IncidentBoardRules). Each case keeps its current stage in
 * data.status and what happened at each stage in data.stages.{stage}; the
 * previous stages are never changed. Each activity extends it in
 * App\Http\Services\Sisat\{Module}\{Activity}.
 */
abstract class IncidentBoardResult implements StoresActivityResult
{
    /**
     * @return class-string<CaseFlow>
     */
    abstract protected function stages(): string;

    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        return match ($validated['step']) {
            'store' => $this->register($company, $activity, $validated),
            'advance' => $this->advance($company, $activity, $validated),
        };
    }

    /**
     * A new case starts in the first stage.
     *
     * @param  array<string, mixed>  $validated
     */
    private function register(Company $company, SisatActivity $activity, array $validated): SisatResult
    {
        $firstStage = $this->stages()::cases()[0]->value;

        return $activity->results()->create([
            'company_id' => $company->id,
            'data' => [
                'work_incident' => $validated['work_incident'],
                'employee' => ['id' => (int) $validated['employee']['id']],
                'date' => $validated['date'],
                'description' => $validated['description'] ?? null,
                'status' => $firstStage,
                'stages' => [
                    $firstStage => $this->stamp(),
                ],
            ],
        ]);
    }

    /**
     * Moves the case to its next stage with the date, the details and the
     * evidence of that stage. The rules already checked that the case is
     * still in the stage it was in when the form was opened.
     *
     * @param  array<string, mixed>  $validated
     */
    private function advance(Company $company, SisatActivity $activity, array $validated): SisatResult
    {
        $incident = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail($validated['result']['id']);

        $data = $incident->data;
        $nextStage = $this->stages()::from($data['status'])->next();

        $data['status'] = $nextStage->value;
        $data['stages'][$nextStage->value] = [
            ...$this->stamp(),
            'date' => $validated['date'],
            'details' => $validated['details'],
            'document' => $this->storeDocument($incident, $validated['document'] ?? null),
        ];

        $incident->update(['data' => $data]);

        return $incident;
    }

    /**
     * Saves the evidence of the stage, if any, as a document of the case.
     *
     * @return array{filename: string, filepath: string, sha256: string}|null
     */
    private function storeDocument(SisatResult $incident, ?UploadedFile $document): ?array
    {
        if ($document === null) {
            return null;
        }

        $storedDocument = store_document($document);
        $incident->documents()->create($storedDocument);

        return $storedDocument;
    }

    /**
     * Who reached the stage and when.
     *
     * @return array{at: string, user_id: int|null}
     */
    private function stamp(): array
    {
        return ['at' => now()->toIso8601String(), 'user_id' => auth()->id()];
    }
}
