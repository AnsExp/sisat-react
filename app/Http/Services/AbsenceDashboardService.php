<?php

namespace App\Http\Services;

use App\Enums\AbsenceCause;
use App\Models\Absence;
use App\Models\Company;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Absenteeism of a company in a period. Only the days of each absence
 * inside the period count, as calendar days.
 */
class AbsenceDashboardService
{
    /**
     * Ranges up to this many months are shown month by month.
     */
    private const MAX_MONTHLY_BUCKETS = 24;

    /**
     * Ranges up to this many months (and longer than the monthly limit) are
     * shown by quarter; longer ones by year.
     */
    private const MAX_QUARTERLY_MONTHS = 96;

    /**
     * Rows of the rankings (employees and diagnoses).
     */
    private const RANKING_SIZE = 10;

    /**
     * The summary and causes of each period, to compare them, and the full
     * stats of the most recent one.
     *
     * @param  list<array{from: CarbonImmutable, to: CarbonImmutable}>  $periods
     * @return array{
     *     periods: list<array{key: string, from: string, to: string, summary: array<string, int|float|null>, causes: list<array<string, mixed>>}>,
     *     detail: array<string, mixed>,
     * }
     */
    public function compare(Company $company, array $periods): array
    {
        $rows = [];
        $stats = null;

        foreach (array_values($periods) as $index => $period) {
            $stats = $this->build($company, $period['from'], $period['to']);
            $rows[] = [
                'key' => 'p'.($index + 1),
                'from' => $period['from']->toDateString(),
                'to' => $period['to']->toDateString(),
                'summary' => $stats['summary'],
                'causes' => $stats['causes'],
            ];
        }

        return ['periods' => $rows, 'detail' => $stats];
    }

    /**
     * @return array{
     *     summary: array{
     *         absences: int,
     *         employees_absent: int,
     *         lost_days: int,
     *         medical_days: int,
     *         employees_total: int,
     *         period_days: int,
     *         medical_rate: float|null,
     *     },
     *     causes: list<array{cause: string, label: string, is_medical: bool, absences: int, days: int}>,
     *     trend: array{
     *         granularity: 'month'|'quarter'|'year',
     *         buckets: list<array{from: string, to: string, medical_days: int, other_days: int}>,
     *     },
     *     workspaces: list<array{name: string, absences: int, employees: int, days: int}>,
     *     employees: list<array{key: string, id_card: string, full_name: string, workspace: string|null, dismissed: bool, absences: int, days: int, medical_days: int}>,
     *     diagnoses: list<array{code: string, absences: int, days: int}>,
     * }
     */
    public function build(Company $company, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $absences = Absence::query()
            ->whereIn('employee_id', $company->employees()->employedFrom($from)->select('id'))
            ->overlapping($from->toDateString(), $to->toDateString())
            ->with('employee.workspace')
            ->get();

        $daysIn = fn (Collection $absences, ?CarbonImmutable $start = null, ?CarbonImmutable $end = null): int => $absences
            ->sum(fn (Absence $absence) => $absence->daysBetween($start ?? $from, $end ?? $to));
        $medical = fn (Collection $absences): Collection => $absences->filter(fn (Absence $absence) => $absence->cause->isMedical());

        $employeesTotal = $company->employees()->employedFrom($from)->count();
        $periodDays = (int) $from->diffInDays($to) + 1;
        $medicalDays = $daysIn($medical($absences));

        return [
            'summary' => [
                'absences' => $absences->count(),
                'employees_absent' => $absences->unique('employee_id')->count(),
                'lost_days' => $daysIn($absences),
                'medical_days' => $medicalDays,
                'employees_total' => $employeesTotal,
                'period_days' => $periodDays,
                'medical_rate' => $employeesTotal === 0
                    ? null
                    : round($medicalDays / ($employeesTotal * $periodDays) * 100, 2),
            ],
            'causes' => array_map(function (AbsenceCause $cause) use ($absences, $daysIn) {
                $ofCause = $absences->filter(fn (Absence $absence) => $absence->cause === $cause);

                return [
                    'cause' => $cause->value,
                    'label' => $cause->label(),
                    'is_medical' => $cause->isMedical(),
                    'absences' => $ofCause->count(),
                    'days' => $daysIn($ofCause),
                ];
            }, AbsenceCause::cases()),
            'trend' => $this->trend($absences, $from, $to),
            'workspaces' => $absences
                ->groupBy(fn (Absence $absence) => $absence->employee->workspace?->name ?? 'Sin área')
                ->map(fn (Collection $absences, string $name) => [
                    'name' => $name,
                    'absences' => $absences->count(),
                    'employees' => $absences->unique('employee_id')->count(),
                    'days' => $daysIn($absences),
                ])
                ->sortBy([['days', 'desc'], ['name', 'asc']])
                ->values()
                ->all(),
            'employees' => $absences
                ->groupBy('employee_id')
                ->map(fn (Collection $absences) => [
                    'key' => $absences->first()->employee->key,
                    'id_card' => $absences->first()->employee->id_card,
                    'full_name' => Str::squish($absences->first()->employee->display_name()),
                    'workspace' => $absences->first()->employee->workspace?->name,
                    'dismissed' => $absences->first()->employee->fired_at !== null,
                    'absences' => $absences->count(),
                    'days' => $daysIn($absences),
                    'medical_days' => $daysIn($medical($absences)),
                ])
                ->sortBy([['days', 'desc'], ['full_name', 'asc']])
                ->take(self::RANKING_SIZE)
                ->values()
                ->all(),
            'diagnoses' => $absences
                ->whereNotNull('diagnosis_code')
                ->groupBy('diagnosis_code')
                ->map(fn (Collection $absences, string $code) => [
                    'code' => $code,
                    'absences' => $absences->count(),
                    'days' => $daysIn($absences),
                ])
                ->sortBy([['days', 'desc'], ['code', 'asc']])
                ->take(self::RANKING_SIZE)
                ->values()
                ->all(),
        ];
    }

    /**
     * Days lost by month, quarter or year between both dates, medical and
     * not. The first and last buckets are cut to the dates.
     *
     * @param  Collection<int, Absence>  $absences
     * @return array{
     *     granularity: 'month'|'quarter'|'year',
     *     buckets: list<array{from: string, to: string, medical_days: int, other_days: int}>,
     * }
     */
    private function trend(Collection $absences, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $months = $from->startOfMonth()->diffInMonths($to->startOfMonth()) + 1;
        $granularity = match (true) {
            $months <= self::MAX_MONTHLY_BUCKETS => 'month',
            $months <= self::MAX_QUARTERLY_MONTHS => 'quarter',
            default => 'year',
        };

        [$medical, $other] = $absences->partition(fn (Absence $absence) => $absence->cause->isMedical());
        $daysIn = fn (Collection $absences, CarbonImmutable $start, CarbonImmutable $end): int => $absences
            ->sum(fn (Absence $absence) => $absence->daysBetween($start, $end));

        $buckets = [];
        $start = match ($granularity) {
            'month' => $from->startOfMonth(),
            'quarter' => $from->startOfQuarter(),
            'year' => $from->startOfYear(),
        };

        while ($start->lte($to)) {
            $end = (match ($granularity) {
                'month' => $start->endOfMonth(),
                'quarter' => $start->endOfQuarter(),
                'year' => $start->endOfYear(),
            })->startOfDay();

            $bucketFrom = $start->max($from);
            $bucketTo = $end->min($to);

            $buckets[] = [
                'from' => $bucketFrom->toDateString(),
                'to' => $bucketTo->toDateString(),
                'medical_days' => $daysIn($medical, $bucketFrom, $bucketTo),
                'other_days' => $daysIn($other, $bucketFrom, $bucketTo),
            ];

            $start = $end->addDay();
        }

        return ['granularity' => $granularity, 'buckets' => $buckets];
    }
}
