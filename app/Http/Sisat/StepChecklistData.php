<?php

namespace App\Http\Sisat;

use App\Enums\Concerns\StepFlow;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use App\Support\StepChecklist;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * Props of a step checklist board: one row per item, with a checkbox per
 * step of its enum. Each activity extends it in
 * App\Http\Sisat\{Module}\{Activity} and says which items it lists.
 */
abstract class StepChecklistData implements ActivityData
{
    /**
     * @return class-string<StepFlow>
     */
    abstract protected function steps(): string;

    /**
     * Rows of the board, in the order they are shown. "group" puts the row
     * under a heading, such as the workspace of a position.
     *
     * @return Collection<int, array{record: SisatResult, name: string, group?: string|null}>
     */
    abstract protected function rows(Company $company, SisatActivity $activity): Collection;

    /**
     * Whether the user adds and removes the items in this activity, or they
     * come from another module.
     */
    protected function itemsAreEntered(): bool
    {
        return false;
    }

    /**
     * Extra fields of an item that only this activity has.
     *
     * @return array<string, mixed>
     */
    protected function itemExtras(SisatResult $record): array
    {
        return [];
    }

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $steps = $this->steps();

        return [
            'steps' => array_map(fn (StepFlow $step) => [
                'value' => $step->value,
                'label' => $step->label(),
                'plural_label' => $step->pluralLabel(),
            ], $steps::cases()),
            'items_are_entered' => $this->itemsAreEntered(),
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'checklist' => Inertia::defer(function () use ($company, $activity, $steps) {
                $rows = $this->rows($company, $activity);

                return [
                    'totals' => StepChecklist::totals($steps, $rows->pluck('record')),
                    'items' => $rows->map(fn (array $row) => $this->item($row, $steps))->values()->all(),
                ];
            }),
        ];
    }

    /**
     * @param  array{record: SisatResult, name: string, group?: string|null}  $row
     * @param  class-string<StepFlow>  $steps
     * @return array<string, mixed>
     */
    private function item(array $row, string $steps): array
    {
        $record = $row['record'];
        $checklist = new StepChecklist($record, $steps);

        return [
            'id' => $record->id,
            'name' => $row['name'],
            'group' => $row['group'] ?? null,
            'stages' => collect($steps::cases())
                ->mapWithKeys(fn (StepFlow $step) => [
                    $step->value => $checklist->isChecked($step)
                        ? ($checklist->reachedAt($step)?->toIso8601String() ?? '')
                        : null,
                ])
                ->all(),
            'evidences' => collect($record->data['evidences'] ?? [])
                ->map(fn (array $evidence) => [
                    'step' => $evidence['step'],
                    'filename' => $evidence['filename'],
                    'sha256' => $evidence['sha256'],
                ])
                ->values()
                ->all(),
            ...$this->itemExtras($record),
        ];
    }
}
