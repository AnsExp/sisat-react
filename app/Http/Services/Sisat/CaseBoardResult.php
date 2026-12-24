<?php

namespace App\Http\Services\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use Illuminate\Http\UploadedFile;

/**
 * Cases of a "cases" board (see CaseBoardRules). Each case keeps its current
 * stage in data.status and what happened at each stage in
 * data.stages.{stage}; the previous stages are never changed:
 *
 *   data = [
 *     'type' => …, 'employee' => ['id' => …] | null, 'date' => Y-m-d, 'description' => …,
 *     'status' => '{stage}',
 *     'stages' => ['{stage}' => ['at', 'user_id', 'date', 'details', 'document']],
 *   ]
 *
 * Each activity extends it in App\Http\Services\Sisat\{Module}\{Activity}.
 */
class CaseBoardResult implements StoresActivityResult
{
    /** Field of the type of case, in the request and in the data. */
    protected const TYPE_FIELD = 'type';

    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        return match ($validated['step']) {
            'store' => $this->register($company, $activity, $validated),
            'advance' => $this->advance($company, $activity, $validated),
            default => $this->storeOtherStep($company, $activity, $validated),
        };
    }

    /**
     * Saves a step a board adds to "store" and "advance"; its rules already
     * accepted it.
     *
     * @param  array<string, mixed>  $validated
     */
    protected function storeOtherStep(Company $company, SisatActivity $activity, array $validated): SisatResult
    {
        throw new \LogicException("Unknown step {$validated['step']}.");
    }

    /**
     * Stages of the board, in the order of the flow.
     *
     * @return list<string>
     */
    protected function stageValues(SisatActivity $activity): array
    {
        return array_keys(Board::config($activity, 'cases')['stages']);
    }

    /**
     * A new case starts in the first stage.
     *
     * @param  array<string, mixed>  $validated
     */
    private function register(Company $company, SisatActivity $activity, array $validated): SisatResult
    {
        $firstStage = $this->stageValues($activity)[0];

        return $activity->results()->create([
            'company_id' => $company->id,
            'data' => [
                static::TYPE_FIELD => $validated[static::TYPE_FIELD],
                'employee' => isset($validated['employee']) ? ['id' => (int) $validated['employee']['id']] : null,
                'date' => $validated['date'],
                'description' => $validated['description'] ?? null,
                'status' => $firstStage,
                'stages' => [$firstStage => Board::stamp()],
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
        $case = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail($validated['result']['id']);

        $data = $case->data;
        $stages = $this->stageValues($activity);
        $nextStage = $stages[array_search($data['status'], $stages, true) + 1];

        $data['status'] = $nextStage;
        $data['stages'][$nextStage] = [
            ...Board::stamp(),
            'date' => $validated['date'],
            'details' => $validated['details'],
            'document' => $this->storeDocument($case, $validated['document'] ?? null),
        ];

        $case->update(['data' => $data]);

        return $case;
    }

    /**
     * Saves the evidence of the stage, if any, as a document of the case.
     *
     * @return array{id: int, filename: string}|null
     */
    protected function storeDocument(SisatResult $case, ?UploadedFile $document): ?array
    {
        if ($document === null) {
            return null;
        }

        $storedDocument = store_document($document, $case->company);
        $case->documents()->attach($storedDocument);

        return $storedDocument->reference();
    }
}
