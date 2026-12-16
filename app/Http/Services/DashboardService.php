<?php

namespace App\Http\Services;

use App\Enums\AccidentInvestigationProcedureType;
use App\Models\Absence;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\SisatActivity;
use App\Models\SisatResult;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Overview of a company for the main dashboard, from the data the system
 * already keeps: employees, SISAT progress, absences, accidents and
 * vulnerability groups.
 */
class DashboardService
{
    /**
     * Activity whose cases are the accidents and incidents (SISAT 5.a).
     */
    public const ACCIDENTS_ACTIVITY = 'accident-investigation-procedure';

    /**
     * Months of the accidents chart, the current one included.
     */
    private const ACCIDENT_MONTHS = 12;

    /**
     * Days ahead to warn about vulnerability conditions that end.
     */
    private const EXPIRING_DAYS = 30;

    /**
     * Months ahead to warn about FEMO evaluations that expire.
     */
    private const FEMO_EXPIRING_MONTHS = 2;

    /**
     * Rows of each list of the "to attend" card.
     */
    private const ATTENTION_ROWS = 6;

    public function __construct(
        private SisatProgressService $sisatProgress,
        private AbsenceDashboardService $absenceDashboard,
    ) {}

    /**
     * @return array{
     *     employees: array{total: int, new_this_month: int},
     *     sisat: array{progress: float, modules: int, completed_modules: int, activities: int, completed: int, in_progress: int, pending: int},
     *     modules: list<array{name: string, slug: string, progress: float}>,
     *     absences: array{
     *         year: int,
     *         lost_days: int,
     *         medical_rate: float|null,
     *         trend: array{granularity: string, buckets: list<array{from: string, to: string, medical_days: int, other_days: int}>},
     *     },
     *     accidents: array{
     *         types: list<array{key: string, label: string}>,
     *         year: array<string, int>,
     *         months: list<array{from: string, to: string, counts: array<string, int>}>,
     *     },
     *     vulnerability_groups: list<array{slug: string, name: string, employees: int}>,
     *     workspaces: list<array{name: string, employees: int}>,
     *     femo: array{pending: int, expiring: int, up_to_date: int, expiring_months: int},
     *     attention: array{
     *         absent_today: list<array{key: string, full_name: string, cause: string, ends_on: string}>,
     *         absent_today_total: int,
     *         expiring_vulnerabilities: list<array{key: string, full_name: string, group: string, valid_to: string}>,
     *         expiring_vulnerabilities_total: int,
     *         pending_activities: list<array{name: string, slug: string, module: string, module_slug: string}>,
     *         pending_activities_total: int,
     *     },
     * }
     */
    public function build(Company $company): array
    {
        $today = today()->toImmutable();
        $sisat = $this->sisatProgress->build($company);
        $absences = $this->absenceDashboard->build($company, $today->startOfYear(), $today);

        return [
            'employees' => [
                'total' => $company->employees()->working()->count(),
                'new_this_month' => $company->employees()->working()->where('created_at', '>=', $today->startOfMonth())->count(),
            ],
            'sisat' => [
                'progress' => $sisat['progress'],
                'modules' => $sisat['summary']['modules'],
                'completed_modules' => $sisat['summary']['completedModules'],
                'activities' => $sisat['summary']['activities'],
                'completed' => $sisat['summary']['completed'],
                'in_progress' => $sisat['summary']['inProgress'],
                'pending' => $sisat['summary']['pending'],
            ],
            'modules' => array_map(fn (array $module) => [
                'name' => $module['name'],
                'slug' => $module['slug'],
                'progress' => $module['progress'],
            ], $sisat['modules']),
            'absences' => [
                'year' => $today->year,
                'lost_days' => $absences['summary']['lost_days'],
                'medical_rate' => $absences['summary']['medical_rate'],
                'trend' => $absences['trend'],
            ],
            'accidents' => $this->accidents($company, $today),
            'vulnerability_groups' => $this->vulnerabilityGroups($company),
            'workspaces' => $company->workspaces()
                ->withCount(['employees' => fn ($query) => $query->working()])
                ->orderByDesc('employees_count')
                ->orderBy('name')
                ->get()
                ->map(fn ($workspace) => ['name' => $workspace->name, 'employees' => $workspace->employees_count])
                ->all(),
            'femo' => $this->femo($company),
            'attention' => $this->attention($company, $today, $sisat['modules']),
        ];
    }

    /**
     * Employees by the state of their FEMO evaluation today. The three
     * groups do not overlap: pending (none in the last year), expiring (up
     * to date, but due in the next months) and up to date (the rest).
     *
     * @return array{pending: int, expiring: int, up_to_date: int, expiring_months: int}
     */
    private function femo(Company $company): array
    {
        $validSince = Employee::femoValidSince();
        $total = $company->employees()->working()->count();
        $current = $company->employees()->working()->femoEvaluatedAfter($validSince)->count();
        $notExpiring = $company->employees()
            ->working()
            ->femoEvaluatedAfter($validSince->copy()->addMonths(self::FEMO_EXPIRING_MONTHS))
            ->count();

        return [
            'pending' => $total - $current,
            'expiring' => $current - $notExpiring,
            'up_to_date' => $notExpiring,
            'expiring_months' => self::FEMO_EXPIRING_MONTHS,
        ];
    }

    /**
     * Accidents and incidents of the SISAT 5.a cases by type: this year and
     * month by month in the last months. They count by the day they
     * happened.
     *
     * @return array{
     *     types: list<array{key: string, label: string}>,
     *     year: array<string, int>,
     *     months: list<array{from: string, to: string, counts: array<string, int>}>,
     * }
     */
    private function accidents(Company $company, CarbonImmutable $today): array
    {
        $types = AccidentInvestigationProcedureType::cases();
        $firstMonth = $today->startOfMonth()->subMonths(self::ACCIDENT_MONTHS - 1);
        $since = $firstMonth->min($today->startOfYear());
        $activity = SisatActivity::query()->where('slug', self::ACCIDENTS_ACTIVITY)->first();

        $cases = $activity === null ? collect() : SisatResult::query()
            ->where('company_id', $company->id)
            ->where('sisat_activity_id', $activity->id)
            ->get()
            ->map(fn (SisatResult $result) => [
                'type' => AccidentInvestigationProcedureType::tryFrom((string) ($result->data['work_incident'] ?? '')),
                'date' => isset($result->data['date']) ? CarbonImmutable::parse($result->data['date'])->startOfDay() : null,
            ])
            ->filter(fn (array $case) => $case['type'] !== null && $case['date'] !== null && $case['date']->betweenIncluded($since, $today));

        $countByType = fn (Collection $cases): array => collect($types)
            ->mapWithKeys(fn (AccidentInvestigationProcedureType $type) => [
                $type->value => $cases->where('type', $type)->count(),
            ])
            ->all();

        $months = [];

        for ($month = $firstMonth; $month->lte($today); $month = $month->addMonth()) {
            $end = $month->endOfMonth()->startOfDay()->min($today);

            $months[] = [
                'from' => $month->toDateString(),
                'to' => $end->toDateString(),
                'counts' => $countByType($cases->filter(fn (array $case) => $case['date']->betweenIncluded($month, $end))),
            ];
        }

        return [
            'types' => array_map(fn (AccidentInvestigationProcedureType $type) => [
                'key' => $type->value,
                'label' => $type->label(),
            ], $types),
            'year' => $countByType($cases->filter(fn (array $case) => $case['date']->year === $today->year)),
            'months' => $months,
        ];
    }

    /**
     * Employees in each vulnerability group today, the largest first.
     *
     * @return list<array{slug: string, name: string, employees: int}>
     */
    private function vulnerabilityGroups(Company $company): array
    {
        return EmployeeVulnerability::query()
            ->active()
            ->whereIn('employee_id', $company->employees()->working()->select('id'))
            ->with('vulnerabilityGroup')
            ->get()
            ->groupBy('vulnerability_group_id')
            ->map(fn (Collection $vulnerabilities) => [
                'slug' => $vulnerabilities->first()->vulnerabilityGroup->slug,
                'name' => $vulnerabilities->first()->vulnerabilityGroup->name,
                'employees' => $vulnerabilities->unique('employee_id')->count(),
            ])
            ->sortBy([['employees', 'desc'], ['name', 'asc']])
            ->values()
            ->all();
    }

    /**
     * What needs attention today: employees absent today, vulnerability
     * conditions that end soon and SISAT activities not started.
     *
     * @param  list<array<string, mixed>>  $modules  Modules of SisatProgressService.
     * @return array{
     *     absent_today: list<array{key: string, full_name: string, cause: string, ends_on: string}>,
     *     absent_today_total: int,
     *     expiring_vulnerabilities: list<array{key: string, full_name: string, group: string, valid_to: string}>,
     *     expiring_vulnerabilities_total: int,
     *     pending_activities: list<array{name: string, slug: string, module: string, module_slug: string}>,
     *     pending_activities_total: int,
     * }
     */
    private function attention(Company $company, CarbonImmutable $today, array $modules): array
    {
        $absentToday = Absence::query()
            ->whereIn('employee_id', $company->employees()->working()->select('id'))
            ->overlapping($today->toDateString(), $today->toDateString())
            ->with('employee')
            ->orderBy('ends_on')
            ->get();

        $expiring = EmployeeVulnerability::query()
            ->active()
            ->whereIn('employee_id', $company->employees()->working()->select('id'))
            ->whereDate('valid_to', '<=', $today->addDays(self::EXPIRING_DAYS)->toDateString())
            ->with(['employee', 'vulnerabilityGroup'])
            ->orderBy('valid_to')
            ->get();

        $pendingActivities = collect($modules)
            ->flatMap(fn (array $module) => collect($module['activities'])
                ->where('status', 'pending')
                ->map(fn (array $activity) => [
                    'name' => $activity['name'],
                    'slug' => $activity['slug'],
                    'module' => $module['name'],
                    'module_slug' => $module['slug'],
                ]));

        return [
            'absent_today' => $absentToday->take(self::ATTENTION_ROWS)->map(fn (Absence $absence) => [
                'key' => $absence->employee->key,
                'full_name' => Str::squish($absence->employee->display_name()),
                'cause' => $absence->cause->label(),
                'ends_on' => $absence->ends_on->toDateString(),
            ])->values()->all(),
            'absent_today_total' => $absentToday->count(),
            'expiring_vulnerabilities' => $expiring->take(self::ATTENTION_ROWS)->map(fn (EmployeeVulnerability $vulnerability) => [
                'key' => $vulnerability->employee->key,
                'full_name' => Str::squish($vulnerability->employee->display_name()),
                'group' => $vulnerability->vulnerabilityGroup->name,
                'valid_to' => $vulnerability->valid_to->toDateString(),
            ])->values()->all(),
            'expiring_vulnerabilities_total' => $expiring->count(),
            'pending_activities' => $pendingActivities->take(self::ATTENTION_ROWS)->values()->all(),
            'pending_activities_total' => $pendingActivities->count(),
        ];
    }
}
