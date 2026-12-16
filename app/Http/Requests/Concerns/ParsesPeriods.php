<?php

namespace App\Http\Requests\Concerns;

use Carbon\CarbonImmutable;

/**
 * Reads periods of time from the query string of a dashboard. Invalid
 * values are ignored instead of failing the request.
 */
trait ParsesPeriods
{
    /**
     * The periods to compare (?periods[0][from]=...&periods[0][to]=...), by
     * start date and at most $max. Without a valid one, the current year up
     * to today.
     *
     * @return list<array{from: CarbonImmutable, to: CarbonImmutable}>
     */
    protected function periodsFromQuery(int $max): array
    {
        $periods = collect((array) $this->query('periods', []))
            ->map(fn ($period) => is_array($period) ? $this->parsePeriod($period['from'] ?? null, $period['to'] ?? null) : null)
            ->filter()
            ->take($max)
            ->sortBy(fn (array $period) => $period['from']->toDateString().$period['to']->toDateString())
            ->values()
            ->all();

        return $periods ?: [['from' => today()->toImmutable()->startOfYear(), 'to' => today()->toImmutable()]];
    }

    /**
     * Both dates as Y-m-d, the start not after the end; otherwise null.
     *
     * @return array{from: CarbonImmutable, to: CarbonImmutable}|null
     */
    protected function parsePeriod(mixed $from, mixed $to): ?array
    {
        $from = $this->parseDate($from);
        $to = $this->parseDate($to);

        if ($from === null || $to === null || $from->gt($to)) {
            return null;
        }

        return ['from' => $from, 'to' => $to];
    }

    protected function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== null && $date->toDateString() === $value ? $date : null;
    }
}
