<?php

namespace App\Http\Services\Sisat;

use App\Enums\DocumentStage;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use Illuminate\Validation\ValidationException;

/**
 * Saves the changes of a "document" board (see DocumentBoardRules), in a
 * single record per company:
 *
 *   data = [
 *     'stage'    => DocumentStage,
 *     'stages'   => ['{stage}' => ['at' => ISO8601, 'user_id' => …]],
 *     'checks'   => ['{content}' => ['at' => …, 'user_id' => …]],
 *     'versions' => [['name', 'notes', 'document' => […], 'at', 'user_id'], …],
 *   ]
 *
 * Each activity extends it in App\Http\Services\Sisat\{Module}\{Activity}.
 */
class DocumentBoardResult implements StoresActivityResult
{
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        $record = $this->record($company, $activity);

        $record->update(['data' => match ($validated['step']) {
            'advance' => $this->advance($record->data, $validated, $activity),
            'check' => $this->check($record->data, $validated),
            'version' => $this->addVersion($record, $validated),
        }]);

        return $record;
    }

    private function record(Company $company, SisatActivity $activity): SisatResult
    {
        return $activity->results()->where('company_id', $company->id)->oldest('id')->lockForUpdate()->first()
            ?? $activity->results()->create([
                'company_id' => $company->id,
                'data' => [
                    'stage' => DocumentStage::DRAFT->value,
                    'stages' => [DocumentStage::DRAFT->value => Board::stamp()],
                    'checks' => [],
                    'versions' => [],
                ],
            ]);
    }

    /**
     * "from" is the stage the user saw: someone else may have moved the
     * document since then.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function advance(array $data, array $validated, SisatActivity $activity): array
    {
        $next = DocumentStage::from($data['stage'])->next();

        if ($data['stage'] !== $validated['from'] || $next === null) {
            throw ValidationException::withMessages(['from' => 'El documento cambió de etapa o ya está vigente. Revisa su estado.']);
        }

        $missing = array_diff_key(Board::config($activity, 'document')['checklist'], $data['checks']);

        if ($next->needsAllContents() && $missing !== []) {
            throw ValidationException::withMessages(['from' => 'Marca todos los contenidos mínimos antes de aprobar.']);
        }

        return $this->moveTo($data, $next);
    }

    /**
     * An approved or current document that loses a content goes back to review.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function check(array $data, array $validated): array
    {
        $content = $validated['content'];

        if ((bool) $validated['checked']) {
            $data['checks'][$content] ??= Board::stamp();

            return $data;
        }

        unset($data['checks'][$content]);

        return DocumentStage::from($data['stage'])->needsAllContents()
            ? $this->moveTo($data, DocumentStage::REVIEW)
            : $data;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function addVersion(SisatResult $record, array $validated): array
    {
        $document = store_document($validated['document'], $record->company);
        $record->documents()->attach($document);

        $data = $record->data;
        $data['versions'][] = Board::stamp() + [
            'name' => trim($validated['name']),
            'notes' => $validated['notes'] ?? null,
            'document' => $document->reference(),
        ];

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function moveTo(array $data, DocumentStage $stage): array
    {
        $data['stage'] = $stage->value;
        $data['stages'][$stage->value] = Board::stamp();

        return $data;
    }
}
