<?php

namespace App\Http\Sisat\PreventiveActions;

use App\Enums\ControlHierarchy;
use App\Enums\ControlMeasureState;
use App\Enums\ControlRiskLevel;
use App\Http\Sisat\ActivityData;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use App\Support\Boards\Board;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * Props of the control plan: its measures, from the most to the least
 * effective level of the hierarchy, and their indicators.
 */
class HierarchyRiskControls implements ActivityData
{
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $suggestions = collect(Board::config($activity, 'controls')['suggestions'] ?? []);

        return [
            'options' => [
                'levels' => $this->options(ControlRiskLevel::cases()),
                'hierarchy' => $this->options(ControlHierarchy::cases()),
                'states' => $this->options(ControlMeasureState::cases()),
            ],
            'suggestions' => [
                'hazards' => $suggestions->pluck(0)->all(),
                'measures' => $suggestions->pluck(1)->all(),
            ],
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'plan' => Inertia::defer(fn () => $this->plan($company, $activity)),
        ];
    }

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     by_hierarchy: array<string, int>,
     *     totals: array{measures: int, implemented: int, upper: int, due: int, on_time: int},
     * }
     */
    private function plan(Company $company, SisatActivity $activity): array
    {
        $records = Board::records($activity, $company)
            ->filter(fn (SisatResult $record) => isset($record->data['measure']))
            ->sortBy([
                fn (SisatResult $a, SisatResult $b) => $this->hierarchyOf($a)->rank() <=> $this->hierarchyOf($b)->rank(),
                fn (SisatResult $a, SisatResult $b) => $a->data['measure']['due'] <=> $b->data['measure']['due'],
            ])
            ->values();

        return [
            'items' => $records->map(fn (SisatResult $record) => [
                'id' => $record->id,
                ...$record->data['measure'],
                'state' => $record->data['state'],
                'is_overdue' => ! $this->isImplemented($record) && $record->data['measure']['due'] < now()->toDateString(),
            ])->all(),
            'by_hierarchy' => collect(ControlHierarchy::cases())
                ->mapWithKeys(fn (ControlHierarchy $hierarchy) => [
                    $hierarchy->value => $records->where('data.measure.hierarchy', $hierarchy->value)->count(),
                ])
                ->all(),
            'totals' => $this->totals($records),
        ];
    }

    /**
     * "upper" are the implemented measures of the upper levels of the
     * hierarchy (indicator 4.a.3); "on_time" the ones implemented by their
     * deadline, out of those whose deadline arrived, "due" (4.a.1).
     *
     * @param  Collection<int, SisatResult>  $records
     * @return array{measures: int, implemented: int, upper: int, due: int, on_time: int}
     */
    private function totals(Collection $records): array
    {
        $implemented = $records->filter(fn (SisatResult $record) => $this->isImplemented($record));
        $due = $records->filter(fn (SisatResult $record) => $record->data['measure']['due'] <= now()->toDateString());

        return [
            'measures' => $records->count(),
            'implemented' => $implemented->count(),
            'upper' => $implemented->filter(fn (SisatResult $record) => $this->hierarchyOf($record)->isUpper())->count(),
            'due' => $due->count(),
            'on_time' => $due->filter(fn (SisatResult $record) => $this->isOnTime($record))->count(),
        ];
    }

    private function isImplemented(SisatResult $record): bool
    {
        return $record->data['state'] === ControlMeasureState::IMPLEMENTED->value;
    }

    private function isOnTime(SisatResult $record): bool
    {
        $implementedAt = $record->data['states'][ControlMeasureState::IMPLEMENTED->value]['at'] ?? null;

        return $this->isImplemented($record)
            && $implementedAt !== null
            // Older records carry the UTC offset: compare the day in Ecuador.
            && Carbon::parse($implementedAt)->setTimezone(config('app.timezone'))->toDateString() <= $record->data['measure']['due'];
    }

    private function hierarchyOf(SisatResult $record): ControlHierarchy
    {
        return ControlHierarchy::from($record->data['measure']['hierarchy']);
    }

    /**
     * @param  list<ControlRiskLevel|ControlHierarchy|ControlMeasureState>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return array_map(fn ($case) => ['value' => $case->value, 'label' => $case->label()], $cases);
    }
}
