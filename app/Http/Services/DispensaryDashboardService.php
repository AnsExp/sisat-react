<?php

namespace App\Http\Services;

use App\Enums\DispensaryCareDisposition;
use App\Enums\DispensaryCareType;
use App\Models\Company;
use App\Models\DispensaryCare;
use App\Support\PeriodBuckets;
use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Cares given in the dispensary of a company in a period, by their date.
 */
class DispensaryDashboardService
{
    /**
     * Rows of the rankings (diagnoses, medications and employees).
     */
    private const RANKING_SIZE = 10;

    /**
     * @return array{
     *     summary: array{cares: int, employees_seen: int, employees_total: int, work_accidents: int, medical_rests: int, referrals: int},
     *     trend: array{granularity: 'day'|'month'|'quarter'|'year', buckets: list<array{from: string, to: string, cares: int}>},
     *     types: list<array{value: string, label: string, cares: int}>,
     *     dispositions: list<array{value: string, label: string, cares: int}>,
     *     diagnoses: list<array{code: string, description: string, cares: int, employees: int}>,
     *     workspaces: list<array{name: string, cares: int, employees: int}>,
     *     medications: list<array{name: string, unit: string, cares: int, quantity: int}>,
     *     employees: list<array{key: string, id_card: string, full_name: string, workspace: string|null, dismissed: bool, cares: int}>,
     * }
     */
    public function build(Company $company, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $cares = DispensaryCare::query()
            ->whereHas('employee', fn (Builder $query) => $query->where('company_id', $company->id))
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with(['employee.workspace', 'cie'])
            ->get();

        $types = $this->countByCase($cares, 'type', DispensaryCareType::cases());
        $dispositions = $this->countByCase($cares, 'disposition', DispensaryCareDisposition::cases());
        $typeCares = array_column($types, 'cares', 'value');
        $dispositionCares = array_column($dispositions, 'cares', 'value');

        return [
            'summary' => [
                'cares' => $cares->count(),
                'employees_seen' => $cares->unique('employee_id')->count(),
                'employees_total' => $company->employees()->employedFrom($from)->count(),
                'work_accidents' => $typeCares[DispensaryCareType::WORK_ACCIDENT->value],
                'medical_rests' => $dispositionCares[DispensaryCareDisposition::MEDICAL_REST->value],
                'referrals' => $dispositionCares[DispensaryCareDisposition::REFERRED->value],
            ],
            'trend' => $this->trend($cares, $from, $to),
            'types' => $types,
            'dispositions' => $dispositions,
            'diagnoses' => $cares
                ->groupBy('cie_id')
                ->map(fn (Collection $cares) => [
                    'code' => $cares->first()->cie->code,
                    'description' => $cares->first()->cie->description,
                    'cares' => $cares->count(),
                    'employees' => $cares->unique('employee_id')->count(),
                ])
                ->sortBy([['cares', 'desc'], ['code', 'asc']])
                ->take(self::RANKING_SIZE)
                ->values()
                ->all(),
            'workspaces' => $cares
                ->groupBy(fn (DispensaryCare $care) => $care->employee->workspace?->name ?? 'Sin área')
                ->map(fn (Collection $cares, string $name) => [
                    'name' => $name,
                    'cares' => $cares->count(),
                    'employees' => $cares->unique('employee_id')->count(),
                ])
                ->sortBy([['cares', 'desc'], ['name', 'asc']])
                ->values()
                ->all(),
            'medications' => $this->medications($cares),
            'employees' => $cares
                ->groupBy('employee_id')
                ->map(fn (Collection $cares) => [
                    'key' => $cares->first()->employee->key,
                    'id_card' => $cares->first()->employee->id_card,
                    'full_name' => Str::squish($cares->first()->employee->display_name()),
                    'workspace' => $cares->first()->employee->workspace?->name,
                    'dismissed' => $cares->first()->employee->fired_at !== null,
                    'cares' => $cares->count(),
                ])
                ->sortBy([['cares', 'desc'], ['full_name', 'asc']])
                ->take(self::RANKING_SIZE)
                ->values()
                ->all(),
        ];
    }

    /**
     * Every case of the enum, also those without cares.
     *
     * @param  Collection<int, DispensaryCare>  $cares
     * @param  list<DispensaryCareType|DispensaryCareDisposition>  $cases
     * @return list<array{value: string, label: string, cares: int}>
     */
    private function countByCase(Collection $cares, string $attribute, array $cases): array
    {
        return array_map(fn (BackedEnum $case) => [
            'value' => $case->value,
            'label' => $case->label(),
            'cares' => $cares->filter(fn (DispensaryCare $care) => $care->{$attribute} === $case)->count(),
        ], $cases);
    }

    /**
     * @param  Collection<int, DispensaryCare>  $cares
     * @return array{granularity: 'day'|'month'|'quarter'|'year', buckets: list<array{from: string, to: string, cares: int}>}
     */
    private function trend(Collection $cares, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $dates = $cares->map(fn (DispensaryCare $care) => $care->date->toDateString());
        $split = PeriodBuckets::split($from, $to);

        return [
            ...$split,
            'buckets' => array_map(fn (array $bucket) => [
                ...$bucket,
                'cares' => $dates->filter(fn (string $date) => $date >= $bucket['from'] && $date <= $bucket['to'])->count(),
            ], $split['buckets']),
        ];
    }

    /**
     * Units handed out, from the copy each care keeps: the kardex also has
     * what left for other reasons. A renamed medication is still one row,
     * with the name of its latest care.
     *
     * @param  Collection<int, DispensaryCare>  $cares
     * @return list<array{name: string, unit: string, cares: int, quantity: int}>
     */
    private function medications(Collection $cares): array
    {
        return $cares
            ->sortBy([['date', 'asc'], ['id', 'asc']])
            ->flatMap(fn (DispensaryCare $care) => $care->medications ?? [])
            ->groupBy('medical_kit_id')
            ->map(fn (Collection $items) => [
                'name' => "{$items->last()['medication']} {$items->last()['presentation']}",
                'unit' => $items->last()['unit'],
                'cares' => $items->count(),
                'quantity' => $items->sum('quantity'),
            ])
            ->sortBy([['quantity', 'desc'], ['name', 'asc']])
            ->take(self::RANKING_SIZE)
            ->values()
            ->all();
    }
}
