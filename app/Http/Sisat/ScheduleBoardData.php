<?php

namespace App\Http\Sisat;

use App\Enums\VerificationFrequency;
use App\Enums\VerificationOutcome;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use App\Support\Boards\Board;
use App\Support\ControlSystemSchedule;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * Props of a "schedule" board (config/sisat_boards.php): the items to
 * verify, with the state of each month of the year. Each activity extends
 * it in App\Http\Sisat\{Module}\{Activity}.
 */
class ScheduleBoardData implements ActivityData
{
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $config = Board::config($activity, 'schedule');
        $year = (int) request()->integer('year', now()->year);

        if ($year < 2000 || $year > 2100) {
            $year = now()->year;
        }

        return [
            'board' => [
                'item' => $config['item'],
                'suggestions' => $config['suggestions'] ?? [],
                'frequencies' => $this->options(VerificationFrequency::cases()),
                'outcomes' => $this->options(VerificationOutcome::cases()),
            ],
            'year' => $year,
            'current_month' => now()->format('Y-m'),
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'schedule' => Inertia::defer(fn () => $this->schedule($company, $activity, $year)),
        ];
    }

    /**
     * "conforming" are the items whose latest verification, of any year, was
     * conforming: the ones known to be operative.
     *
     * @return array{items: list<array<string, mixed>>, totals: array{items: int, conforming: int, executed: int, due: int}}
     */
    private function schedule(Company $company, SisatActivity $activity, int $year): array
    {
        $items = Board::records($activity, $company)
            ->filter(fn (SisatResult $record) => isset($record->data['system']['name']))
            ->sortBy(fn (SisatResult $record) => mb_strtolower($record->data['system']['name']))
            ->map(fn (SisatResult $record) => new ControlSystemSchedule($record))
            ->values();

        return [
            'items' => $items->map(fn (ControlSystemSchedule $item) => $this->item($item, $year))->all(),
            'totals' => [
                'items' => $items->count(),
                'conforming' => $items->filter(fn (ControlSystemSchedule $item) => $item->latestOutcome() === VerificationOutcome::CONFORMING)->count(),
                ...$this->compliance($items, $year),
            ],
        ];
    }

    /**
     * @param  Collection<int, ControlSystemSchedule>  $items
     * @return array{executed: int, due: int}
     */
    private function compliance(Collection $items, int $year): array
    {
        $compliances = $items->map(fn (ControlSystemSchedule $item) => $item->compliance($year));

        return ['executed' => (int) $compliances->sum('executed'), 'due' => (int) $compliances->sum('due')];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(ControlSystemSchedule $item, int $year): array
    {
        return [
            'id' => $item->result->id,
            'name' => $item->name(),
            'frequency_label' => $item->frequency()->label(),
            'months' => array_map(fn (string $month) => [
                'month' => $month,
                'state' => $item->state($month)->value,
                'verification' => $this->verification($item->verification($month)),
            ], ControlSystemSchedule::monthsOf($year)),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $verification
     * @return array<string, mixed>|null
     */
    private function verification(?array $verification): ?array
    {
        if ($verification === null) {
            return null;
        }

        $document = $verification['document'] ?? null;

        return [
            'date' => $verification['date'],
            'outcome' => $verification['outcome'],
            'outcome_label' => VerificationOutcome::from($verification['outcome'])->label(),
            'findings' => $verification['findings'] ?? null,
            'registered_at' => $verification['at'],
            'document' => $document === null ? null : [
                'filename' => $document['filename'],
                'sha256' => $document['sha256'],
            ],
        ];
    }

    /**
     * @param  list<VerificationFrequency|VerificationOutcome>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return array_map(fn ($case) => ['value' => (string) $case->value, 'label' => $case->label()], $cases);
    }
}
