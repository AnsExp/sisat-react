<?php

namespace App\Http\Services\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use Illuminate\Validation\ValidationException;

/**
 * Saves the changes of a "report" board (see ReportBoardRules), one record
 * per period:
 *
 *   data = [
 *     'period'   => ['label' => …],
 *     'sections' => ['{section}' => ['at' => ISO8601, 'user_id' => …]],
 *     'issued'   => null | ['date', 'to', 'document', 'at', 'user_id'],
 *   ]
 *
 * Each activity extends it in App\Http\Services\Sisat\{Module}\{Activity}.
 */
class ReportBoardResult implements StoresActivityResult
{
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        if ($validated['step'] === 'store') {
            return $activity->results()->create([
                'company_id' => $company->id,
                'data' => ['period' => ['label' => trim($validated['period'])], 'sections' => [], 'issued' => null],
            ]);
        }

        $report = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail($validated['result']['id']);

        if (! empty($report->data['issued'])) {
            throw ValidationException::withMessages(['result.id' => 'El informe ya fue emitido y no se puede cambiar.']);
        }

        match ($validated['step']) {
            'section' => $this->toggleSection($report, $validated),
            'issue' => $this->issue($report, $validated, $activity),
            'delete' => $report->delete(),
        };

        return $report;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function toggleSection(SisatResult $report, array $validated): void
    {
        $data = $report->data;

        if ((bool) $validated['checked']) {
            $data['sections'][$validated['section']] ??= Board::stamp();
        } else {
            unset($data['sections'][$validated['section']]);
        }

        $report->update(['data' => $data]);
    }

    /**
     * A report is issued only with all its sections.
     *
     * @param  array<string, mixed>  $validated
     */
    private function issue(SisatResult $report, array $validated, SisatActivity $activity): void
    {
        $data = $report->data;

        if (array_diff_key(Board::config($activity, 'report')['sections'], $data['sections']) !== []) {
            throw ValidationException::withMessages(['result.id' => 'Completa todas las secciones antes de emitir el informe.']);
        }

        $document = isset($validated['document']) ? store_document($validated['document'], $report->company) : null;

        if ($document !== null) {
            $report->documents()->attach($document);
        }

        $data['issued'] = Board::stamp() + [
            'date' => $validated['date'],
            'to' => trim($validated['to']),
            'document' => $document?->reference(),
        ];
        $report->update(['data' => $data]);
    }
}
