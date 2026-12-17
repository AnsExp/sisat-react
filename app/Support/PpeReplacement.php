<?php

namespace App\Support;

use App\Enums\PpeEfficiencyEvaluationStep;
use App\Models\SisatResult;
use Carbon\CarbonImmutable;

/**
 * Replacement of an item of the PPE efficiency evaluation (SISAT 2.1.b):
 * each item may have a useful life in months, and is due again that many
 * months after its last delivery. Stored in its record:
 *
 *   data.item.replacement_months = int | null
 *   data.deliveries = [['date' => Y-m-d, 'user_id' => …], …]
 *
 * Until a delivery is registered, the day the "delivered" step was checked
 * counts as the first delivery.
 */
final class PpeReplacement
{
    /**
     * Activity whose items are the PPE.
     */
    public const ACTIVITY = 'ppe-efficiency-evaluation';

    public const MAX_MONTHS = 120;

    public function __construct(private readonly SisatResult $record) {}

    /**
     * Months between deliveries, or null when the item is not replaced.
     */
    public function months(): ?int
    {
        $months = $this->record->data['item']['replacement_months'] ?? null;

        return $months === null ? null : (int) $months;
    }

    /**
     * Registered deliveries, the most recent first.
     *
     * @return list<array{date: string, user_id: int|null}>
     */
    public function deliveries(): array
    {
        return collect($this->record->data['deliveries'] ?? [])
            ->sortByDesc('date')
            ->values()
            ->all();
    }

    public function lastDelivery(): ?CarbonImmutable
    {
        $date = $this->deliveries()[0]['date']
            ?? $this->record->stageAt(PpeEfficiencyEvaluationStep::DELIVERED->value)?->toDateString();

        return $date === null ? null : CarbonImmutable::parse($date)->startOfDay();
    }

    /**
     * Day the item must be delivered again, or null when it is not replaced
     * or was never delivered.
     */
    public function dueDate(): ?CarbonImmutable
    {
        $months = $this->months();
        $last = $this->lastDelivery();

        return $months === null || $last === null ? null : $last->addMonthsNoOverflow($months);
    }

    public function isOverdue(): bool
    {
        return $this->dueDate()?->lt(CarbonImmutable::today()) ?? false;
    }
}
