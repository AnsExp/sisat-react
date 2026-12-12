<?php

namespace App\Http\Sisat;

use App\Enums\TrainingModality;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use App\Support\Boards\Board;
use Inertia\Inertia;

/**
 * Props of a "program" board (config/sisat_boards.php): the yearly program
 * of trainings, campaigns, drills... and their execution. Each activity
 * extends it in App\Http\Sisat\{Module}\{Activity}.
 */
class ProgramBoardData implements ActivityData
{
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $config = Board::config($activity, 'program');
        $year = (int) request()->integer('year', now()->year);

        if ($year < 2000 || $year > 2100) {
            $year = now()->year;
        }

        return [
            'board' => [
                'participation' => $config['participation'],
                'suggestions' => $config['suggestions'] ?? [],
                'training' => $config['training'] ?? false,
            ],
            'year' => $year,
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'program' => Inertia::defer(fn () => $this->program($company, $activity, $year)),
        ];
    }

    /**
     * Activities programmed in the year, by month, with the totals of the
     * executed ones.
     *
     * @return array{items: list<array<string, mixed>>, totals: array{executed: int, due: int, participants: int, invited: int, evaluated: int, approved: int}}
     */
    private function program(Company $company, SisatActivity $activity, int $year): array
    {
        $items = Board::records($activity, $company)
            ->filter(fn (SisatResult $record) => ($record->data['year'] ?? null) === $year)
            ->sortBy([
                fn (SisatResult $a, SisatResult $b) => $a->data['month'] <=> $b->data['month'],
                fn (SisatResult $a, SisatResult $b) => $a->id <=> $b->id,
            ])
            ->values();

        $executed = $items->filter(fn (SisatResult $item) => self::stateOf($item) === 'done');

        return [
            'items' => $items->map(fn (SisatResult $item) => $this->item($item))->all(),
            'totals' => [
                'executed' => $executed->count(),
                'due' => $items->filter(fn (SisatResult $item) => self::stateOf($item) !== 'planned')->count(),
                'participants' => (int) $executed->sum('data.execution.participants'),
                'invited' => (int) $executed->sum('data.execution.invited'),
                'evaluated' => (int) $executed->sum('data.execution.evaluated'),
                'approved' => (int) $executed->sum('data.execution.approved'),
            ],
        ];
    }

    /**
     * "done" when it was executed, "late" when its month arrived without
     * executing it, or "planned".
     */
    public static function stateOf(SisatResult $item): string
    {
        if (! empty($item->data['execution'])) {
            return 'done';
        }

        $month = sprintf('%04d-%02d', $item->data['year'], $item->data['month']);

        return $month <= now()->format('Y-m') ? 'late' : 'planned';
    }

    /**
     * @return array<string, mixed>
     */
    private function item(SisatResult $item): array
    {
        $execution = $item->data['execution'] ?? null;
        $document = $execution['document'] ?? null;

        return [
            'id' => $item->id,
            'name' => $item->data['activity']['name'],
            'month' => $item->data['month'],
            'invited' => $item->data['invited'],
            'state' => self::stateOf($item),
            'execution' => $execution === null ? null : [
                'date' => $execution['date'],
                'participants' => $execution['participants'],
                'invited' => $execution['invited'],
                'modality_label' => TrainingModality::tryFrom($execution['modality'] ?? '')?->label(),
                'evaluated' => $execution['evaluated'] ?? null,
                'approved' => $execution['approved'] ?? null,
                'document' => $document === null ? null : [
                    'filename' => $document['filename'],
                    'sha256' => $document['sha256'],
                ],
            ],
        ];
    }
}
