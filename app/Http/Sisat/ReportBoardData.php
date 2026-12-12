<?php

namespace App\Http\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use App\Support\Boards\Board;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * Props of a "report" board (config/sisat_boards.php): the report of each
 * period, with its sections and its issue. Each activity extends it in
 * App\Http\Sisat\{Module}\{Activity}.
 */
class ReportBoardData implements ActivityData
{
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $config = Board::config($activity, 'report');

        return [
            'suggestions' => $config['suggestions'] ?? [],
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'reports' => Inertia::defer(fn () => $this->reports($company, $activity, $config['sections'])),
        ];
    }

    /**
     * Reports of the company, the last added first.
     *
     * @param  array<string, string>  $sections
     * @return Collection<int, array<string, mixed>>
     */
    private function reports(Company $company, SisatActivity $activity, array $sections): Collection
    {
        return Board::records($activity, $company)
            ->filter(fn (SisatResult $record) => isset($record->data['period']['label']))
            ->sortByDesc('id')
            ->map(fn (SisatResult $record) => $this->report($record, $sections))
            ->values();
    }

    /**
     * @param  array<string, string>  $sections
     * @return array<string, mixed>
     */
    private function report(SisatResult $record, array $sections): array
    {
        $issued = $record->data['issued'] ?? null;
        $document = $issued['document'] ?? null;

        return [
            'id' => $record->id,
            'period' => $record->data['period']['label'],
            'sections' => collect($sections)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'is_done' => isset($record->data['sections'][$key]),
            ])->values()->all(),
            'issued' => $issued === null ? null : [
                'date' => $issued['date'],
                'to' => $issued['to'],
                'document' => $document === null ? null : [
                    'filename' => $document['filename'],
                    'sha256' => $document['sha256'],
                ],
            ],
        ];
    }
}
