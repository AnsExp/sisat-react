<?php

namespace App\Http\Services;

use App\Enums\AccidentInvestigationProcedureType;
use App\Enums\WorkStaff;
use App\Models\Absence;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\SisatActivity;
use App\Models\SisatResult;
use App\Models\User;
use App\Support\AccidentClosure;
use App\Support\AccidentNotice;
use App\Support\PpeReplacement;
use App\Support\StepChecklist;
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
     * Rows of each list of the "to attend" card.
     */
    private const ATTENTION_ROWS = 6;

    /**
     * Rows of each kind of the pending tray.
     */
    private const PENDING_ROWS = 10;

    /**
     * Order of the pending tray: by deadline, then by title.
     */
    private const PENDING_ORDER = [['due', 'asc'], ['title', 'asc']];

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
     *         open: array<string, int>,
     *     },
     *     vulnerability_groups: list<array{slug: string, name: string, employees: int}>|null,
     *     workspaces: list<array{name: string, employees: int}>,
     *     femo: array{pending: int, expired: int, expiring: int, up_to_date: int, expiring_months: int},
     *     attention: array{
     *         absent_today: list<array{key: string, full_name: string, cause: string, ends_on: string}>,
     *         absent_today_total: int,
     *         pending_activities: list<array{name: string, slug: string, module: string, module_slug: string}>,
     *         pending_activities_total: int,
     *     },
     *     pending: array{items: list<array<string, string|null>>, totals: array{iess_notice: int, femo: int, vulnerability?: int, ppe: int}, femo_months: int, vulnerability_days: int, ppe_days: int},
     * }
     *
     * The safety monitor does not get the vulnerability groups (D-070).
     */
    public function build(Company $company, User $user): array
    {
        $today = today()->toImmutable();
        // The manager has no permission for the module, but reads the summary.
        $readsVulnerability = $user->can('read.vulnerability-groups') || WorkStaff::of($user) === [];
        $sisat = $this->sisatProgress->build($company, $user);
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
            'vulnerability_groups' => $readsVulnerability ? $this->vulnerabilityGroups($company) : null,
            'workspaces' => $company->workspaces()
                ->withCount(['employees' => fn ($query) => $query->working()])
                ->orderByDesc('employees_count')
                ->orderBy('name')
                ->get()
                ->map(fn ($workspace) => ['name' => $workspace->name, 'employees' => $workspace->employees_count])
                ->all(),
            'femo' => $this->femo($company),
            'attention' => $this->attention($company, $today, $sisat['modules']),
            'pending' => $this->pending($company, $today, $readsVulnerability),
        ];
    }

    /**
     * Pending items with a deadline, by kind, each sorted by the deadline
     * (the most overdue first): IESS notices of accidents not presented,
     * FEMO evaluations overdue or expiring and vulnerability conditions that
     * end soon. Only the first rows of each kind are sent, with the totals.
     *
     * @return array{
     *     items: list<array{kind: string, key: string, title: string, detail: string, due: string, date: string|null, employee_key: string|null, module_slug: string|null, activity_slug: string|null}>,
     *     totals: array{iess_notice: int, femo: int, vulnerability?: int, ppe: int},
     *     femo_months: int,
     *     vulnerability_days: int,
     * }
     */
    private function pending(Company $company, CarbonImmutable $today, bool $withVulnerability): array
    {
        $groups = [
            'iess_notice' => $this->pendingNotices($company),
            'femo' => $this->pendingFemo($company),
            ...($withVulnerability ? ['vulnerability' => $this->pendingVulnerabilities($company, $today)] : []),
            'ppe' => $this->pendingPpe($company, $today),
        ];

        return [
            'items' => collect($groups)
                ->flatMap(fn (Collection $items) => $items->sortBy(self::PENDING_ORDER)->take(self::PENDING_ROWS))
                ->sortBy(self::PENDING_ORDER)
                ->values()
                ->all(),
            'totals' => array_map(fn (Collection $items) => $items->count(), $groups),
            'femo_months' => Employee::FEMO_EXPIRING_MONTHS,
            'vulnerability_days' => self::EXPIRING_DAYS,
            'ppe_days' => self::EXPIRING_DAYS,
        ];
    }

    /**
     * Accidents whose notice to the IESS has not been presented, due ten
     * working days after the accident.
     *
     * @return Collection<int, array<string, string|null>>
     */
    private function pendingNotices(Company $company): Collection
    {
        $activity = SisatActivity::query()->where('slug', self::ACCIDENTS_ACTIVITY)->with('module')->first();

        if ($activity === null) {
            return collect();
        }

        $cases = SisatResult::query()
            ->where('company_id', $company->id)
            ->where('sisat_activity_id', $activity->id)
            ->get()
            ->filter(function (SisatResult $case) {
                $notice = new AccidentNotice($case);

                return isset($case->data['date']) && $notice->isRequired() && $notice->presentedOn() === null;
            });

        $employees = $company->employees()
            ->whereIn('id', $cases->map(fn (SisatResult $case) => $case->data['employee']['id'] ?? null)->filter())
            ->get()
            ->keyBy('id');

        return $cases->map(function (SisatResult $case) use ($activity, $employees) {
            $employee = $employees->get($case->data['employee']['id'] ?? null);
            $type = AccidentInvestigationProcedureType::from($case->data['work_incident']);

            return $this->pendingItem(
                kind: 'iess_notice',
                key: "iess-{$case->id}",
                title: 'Aviso de accidente al IESS',
                detail: collect([$employee ? Str::squish($employee->display_name()) : null, $type->label()])->filter()->implode(' · '),
                due: (new AccidentNotice($case))->dueDate(),
                date: $case->data['date'],
                moduleSlug: $activity->module->slug,
                activitySlug: $activity->slug,
            );
        })->values();
    }

    /**
     * Employees whose FEMO evaluation is overdue, missing or expiring in the
     * next months. It is due a year after the last one or, without any, on
     * the hiring date (the pre-employment evaluation).
     *
     * @return Collection<int, array<string, string|null>>
     */
    private function pendingFemo(Company $company): Collection
    {
        $notExpiringSince = Employee::femoValidSince()->addMonths(Employee::FEMO_EXPIRING_MONTHS);

        return $company->employees()
            ->working()
            ->whereNot(fn ($query) => $query->femoEvaluatedAfter($notExpiringSince))
            ->withLastFemo()
            ->get()
            ->map(function (Employee $employee) {
                $last = $employee->last_femo_at ? CarbonImmutable::parse($employee->last_femo_at) : null;
                $due = $last?->addYear() ?? CarbonImmutable::parse($employee->hired_at ?? $employee->created_at);

                return $this->pendingItem(
                    kind: 'femo',
                    key: "femo-{$employee->key}",
                    title: Str::squish($employee->display_name()),
                    detail: $last ? 'Evaluación FEMO periódica · última' : 'Sin evaluación FEMO',
                    due: $due->toDateString(),
                    date: $last?->toDateString(),
                    employeeKey: $employee->key,
                );
            });
    }

    /**
     * Vulnerability conditions in force that end in the next days.
     *
     * @return Collection<int, array<string, string|null>>
     */
    private function pendingVulnerabilities(Company $company, CarbonImmutable $today): Collection
    {
        return EmployeeVulnerability::query()
            ->active()
            ->whereIn('employee_id', $company->employees()->working()->select('id'))
            ->whereDate('valid_to', '<=', $today->addDays(self::EXPIRING_DAYS)->toDateString())
            ->with(['employee', 'vulnerabilityGroup'])
            ->get()
            ->map(fn (EmployeeVulnerability $vulnerability) => $this->pendingItem(
                kind: 'vulnerability',
                key: "vulnerability-{$vulnerability->id}",
                title: Str::squish($vulnerability->employee->display_name()),
                detail: "{$vulnerability->vulnerabilityGroup->name} · revisar si sigue vigente",
                due: $vulnerability->valid_to->toDateString(),
                employeeKey: $vulnerability->employee->key,
            ));
    }

    /**
     * PPE whose replacement is overdue or due in the next days (see
     * PpeReplacement).
     *
     * @return Collection<int, array<string, string|null>>
     */
    private function pendingPpe(Company $company, CarbonImmutable $today): Collection
    {
        $activity = SisatActivity::query()->where('slug', PpeReplacement::ACTIVITY)->with('module')->first();

        if ($activity === null) {
            return collect();
        }

        $limit = $today->addDays(self::EXPIRING_DAYS);

        return StepChecklist::enteredItems($activity, $company)
            ->filter(fn (SisatResult $record) => (new PpeReplacement($record))->dueDate()?->lte($limit) ?? false)
            ->map(function (SisatResult $record) use ($activity) {
                $replacement = new PpeReplacement($record);
                $months = $replacement->months();

                return $this->pendingItem(
                    kind: 'ppe',
                    key: "ppe-{$record->id}",
                    title: "Reposición de {$record->data['item']['name']}",
                    detail: "Se repone cada {$months} ".($months === 1 ? 'mes' : 'meses'),
                    due: $replacement->dueDate()->toDateString(),
                    moduleSlug: $activity->module->slug,
                    activitySlug: $activity->slug,
                );
            })
            ->values();
    }

    /**
     * @return array{kind: string, key: string, title: string, detail: string, due: string, date: string|null, employee_key: string|null, module_slug: string|null, activity_slug: string|null}
     */
    private function pendingItem(string $kind, string $key, string $title, string $detail, string $due, ?string $date = null, ?string $employeeKey = null, ?string $moduleSlug = null, ?string $activitySlug = null): array
    {
        return [
            'kind' => $kind,
            'key' => $key,
            'title' => $title,
            'detail' => $detail,
            'due' => $due,
            'date' => $date,
            'employee_key' => $employeeKey,
            'module_slug' => $moduleSlug,
            'activity_slug' => $activitySlug,
        ];
    }

    /**
     * Employees by the state of their FEMO evaluation today. The four
     * groups do not overlap: pending (never evaluated), expired (the last
     * one is a year old or more), expiring (up to date, but due in the next
     * months) and up to date (the rest).
     *
     * @return array{pending: int, expired: int, expiring: int, up_to_date: int, expiring_months: int}
     */
    private function femo(Company $company): array
    {
        $validSince = Employee::femoValidSince();
        $pending = $company->employees()->working()->femoPending()->count();
        $expired = $company->employees()->working()->femoExpired()->count();
        $current = $company->employees()->working()->femoEvaluatedAfter($validSince)->count();
        $notExpiring = $company->employees()
            ->working()
            ->femoEvaluatedAfter($validSince->copy()->addMonths(Employee::FEMO_EXPIRING_MONTHS))
            ->count();

        return [
            'pending' => $pending,
            'expired' => $expired,
            'expiring' => $current - $notExpiring,
            'up_to_date' => $notExpiring,
            'expiring_months' => Employee::FEMO_EXPIRING_MONTHS,
        ];
    }

    /**
     * Accidents and incidents of the SISAT 5.a cases by type: this year and
     * month by month in the last months. They count by the day they
     * happened. Also the cases still open by type, of any date. The
     * erroneous cases do not count.
     *
     * @return array{
     *     types: list<array{key: string, label: string}>,
     *     year: array<string, int>,
     *     months: list<array{from: string, to: string, counts: array<string, int>}>,
     *     open: array<string, int>,
     * }
     */
    private function accidents(Company $company, CarbonImmutable $today): array
    {
        $types = AccidentInvestigationProcedureType::cases();
        $firstMonth = $today->startOfMonth()->subMonths(self::ACCIDENT_MONTHS - 1);
        $since = $firstMonth->min($today->startOfYear());
        $activity = SisatActivity::query()->where('slug', self::ACCIDENTS_ACTIVITY)->first();

        $records = $activity === null ? collect() : SisatResult::query()
            ->where('company_id', $company->id)
            ->where('sisat_activity_id', $activity->id)
            ->get()
            ->filter(fn (SisatResult $result) => (new AccidentClosure($result))->counts());

        $cases = $records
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
            'open' => $countByType($records
                ->reject(fn (SisatResult $result) => (new AccidentClosure($result))->isClosed())
                ->map(fn (SisatResult $result) => ['type' => AccidentInvestigationProcedureType::tryFrom((string) ($result->data['work_incident'] ?? ''))])),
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
     * What needs attention today: employees absent today and SISAT
     * activities not started, without the ones locked for the user. Deadlines go to the pending tray.
     *
     * @param  list<array<string, mixed>>  $modules  Modules of SisatProgressService.
     * @return array{
     *     absent_today: list<array{key: string, full_name: string, cause: string, ends_on: string}>,
     *     absent_today_total: int,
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

        $pendingActivities = collect($modules)
            ->flatMap(fn (array $module) => collect($module['activities'])
                ->where('status', 'pending')
                ->where('access', '!=', SisatProgressService::ACCESS_LOCKED)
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
            'pending_activities' => $pendingActivities->take(self::ATTENTION_ROWS)->values()->all(),
            'pending_activities_total' => $pendingActivities->count(),
        ];
    }
}
