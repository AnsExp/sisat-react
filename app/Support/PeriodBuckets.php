<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Splits a period of time in the bars of a chart: days, months, quarters or
 * years, depending on how long it is.
 */
final class PeriodBuckets
{
    /** Periods up to this many days are shown day by day. */
    private const MAX_DAYS = 31;

    /** Longer ones, up to this many months, month by month. */
    private const MAX_MONTHS = 24;

    /** Longer ones, up to this many months, by quarter; the rest by year. */
    private const MAX_QUARTERLY_MONTHS = 96;

    /**
     * The first and last buckets are cut to the dates.
     *
     * @return array{granularity: 'day'|'month'|'quarter'|'year', buckets: list<array{from: string, to: string}>}
     */
    public static function split(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $months = $from->startOfMonth()->diffInMonths($to->startOfMonth()) + 1;
        $granularity = match (true) {
            $from->diffInDays($to) < self::MAX_DAYS => 'day',
            $months <= self::MAX_MONTHS => 'month',
            $months <= self::MAX_QUARTERLY_MONTHS => 'quarter',
            default => 'year',
        };

        $buckets = [];
        $start = $from->startOfDay();

        while ($start->lte($to)) {
            $end = $start->endOf($granularity)->startOfDay();
            $buckets[] = ['from' => $start->toDateString(), 'to' => $end->min($to)->toDateString()];
            $start = $end->addDay();
        }

        return ['granularity' => $granularity, 'buckets' => $buckets];
    }
}
