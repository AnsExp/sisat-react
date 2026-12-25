<?php

namespace App\Http\Services;

use App\Enums\AbsenceCause;
use App\Enums\AccidentInvestigationProcedureType;
use App\Enums\CompanyCategory;
use App\Enums\CompanyRole;
use App\Enums\HazardRiskLevel;
use App\Enums\HazardType;
use App\Enums\WorkAptitude;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Hazard;
use App\Models\RiskMatrix;
use App\Models\SisatResult;
use App\Models\Training;
use App\Models\User;
use App\Support\AccidentClosure;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Fills the format of the Annual Occupational Health Plan
 * (config/annual_plan.php) with what the system knows of the company. What it
 * does not know is left as a blank to fill in by hand.
 *
 * The plan is shared with the employer and the workers, so it only has totals:
 * it never names anybody, and a health figure of a group with less than
 * MIN_GROUP people is not shown, because it could point to someone.
 */
class AnnualPlanService
{
    public const MIN_GROUP = 3;

    /**
     * Most rows of the table of the highest risks.
     */
    private const RISK_ROWS = 15;

    /**
     * Minutes a month of the physician per worker in categories I to III (art. 19.1).
     */
    private const MONTHLY_MINUTES = 40;

    public function __construct(
        private EmployeeDashboardService $employees,
        private AbsenceDashboardService $absences,
        private DispensaryDashboardService $dispensary,
    ) {}

    /**
     * Year of the plan: it is approved in the last quarter of the previous
     * year (art. 28), so from October on it is the one of the next year.
     */
    public static function year(?CarbonInterface $today = null): int
    {
        $today ??= today();

        return $today->month >= 10 ? $today->year + 1 : $today->year;
    }

    /**
     * What the pages need to offer the plan. Without category the company has
     * no plan.
     *
     * @return array{year: int, category: string|null}
     */
    public static function summary(Company $company): array
    {
        return [
            'year' => self::year(),
            'category' => CompanyCategory::fromCompany($company)?->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Company $company, CompanyCategory $category): array
    {
        $company->loadMissing('ciiu');
        $year = self::year();
        $from = CarbonImmutable::create($year - 1)->startOfDay();
        $to = today()->toImmutable()->min($from->endOfYear()->startOfDay());
        $workers = $company->employees()->working()->count();

        $absences = $this->absences->build($company, $from, $to);
        $accidents = $this->accidents($company, $from, $to, $absences);
        $fitness = $this->fitness($company, $workers);
        $trainings = $company->trainings()->whereIn('year', [$year - 1, $year])->orderBy('id')->get()
            ->sortBy(fn (Training $training) => $training->month->number());
        $hazards = RiskMatrix::latestOf($company)?->load(['hazards.position', 'hazards.workspace']);

        return [
            'company' => $company,
            'category' => $category,
            'format' => config("annual_plan.{$category->name}"),
            'year' => $year,
            'period' => ['from' => $from, 'to' => $to],
            'workers' => $workers,
            'monthlyHours' => in_array($category, [CompanyCategory::CATEGORY_IV, CompanyCategory::CATEGORY_V], true)
                ? null
                : round($workers * self::MONTHLY_MINUTES / 60, 1),
            'physician' => $this->onlyUser($company, CompanyRole::MEDICAL),
            'monitor' => $this->onlyUser($company, CompanyRole::MONITOR),
            'issuedAt' => now(),
            'blocks' => [
                'demographics' => $this->demographics($company),
                'morbidity' => $this->morbidity($company, $from, $to, $absences),
                'fitness' => $fitness,
                'accidents' => $accidents,
                'risks' => $this->risks($hazards),
                'critical_positions' => $this->criticalPositions($hazards),
                'exposure_groups' => $this->exposureGroups($company),
                'trainings' => $trainings->where('year', $year)->values(),
                'vulnerable' => $this->vulnerable($company),
                'medical_kit' => $company->medicalKits()->orderBy('medication')->orderBy('presentation')->get(),
                'indicators' => [
                    'femo_coverage' => $fitness['coverage'],
                    'trainings' => $this->trainingRate($trainings->where('year', $year - 1)),
                    'medical_rate' => $absences['summary']['medical_rate'],
                    'work_accidents' => $accidents['total'],
                ],
            ],
        ];
    }

    /**
     * The only user with the role in the company. With several, who answers
     * for the plan is not known, so it is left blank.
     */
    private function onlyUser(Company $company, CompanyRole $role): ?User
    {
        $users = User::query()
            ->whereHas('companyRoles', fn (Builder $roles) => $roles
                ->where('name', $role->value)
                ->where(config('permission.table_names.model_has_roles').'.'.config('permission.column_names.team_foreign_key'), $company->id))
            ->with('doctor')
            ->limit(2)
            ->get();

        return $users->count() === 1 ? $users->first() : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function demographics(Company $company): ?array
    {
        $stats = $this->employees->build($company, [
            'workspace_id' => null,
            'position_id' => null,
            'gender' => null,
            'min_age' => null,
            'max_age' => null,
            'vulnerability_group_id' => null,
        ]);

        $tenure = ['Menos de 1 año' => 0, '1 a 4 años' => 0, '5 a 9 años' => 0, '10 años o más' => 0, 'Sin fecha de ingreso' => 0];

        foreach ($company->employees()->working()->pluck('hired_at') as $hiredAt) {
            $years = $hiredAt === null ? null : (int) CarbonImmutable::parse($hiredAt)->diffInYears(today());
            $tenure[match (true) {
                $years === null => 'Sin fecha de ingreso',
                $years < 1 => 'Menos de 1 año',
                $years < 5 => '1 a 4 años',
                $years < 10 => '5 a 9 años',
                default => '10 años o más',
            }]++;
        }

        $present = fn (array $rows): array => collect($rows)->where('employees', '>', 0)->pluck('employees', 'label')->all();

        return [
            'groups' => [
                'Sexo' => $present($stats['byGender']),
                'Edad' => $present($stats['byAgeGroup']),
                'Antigüedad en la empresa' => array_filter($tenure),
            ],
            'workspaces' => $present($stats['byWorkspace']),
        ];
    }

    /**
     * Morbidity of the dispensary, the only source of it (D-049), and
     * absenteeism by medical cause. Null without any record.
     *
     * @param  array<string, mixed>  $absences
     * @return array<string, mixed>|null
     */
    private function morbidity(Company $company, CarbonImmutable $from, CarbonImmutable $to, array $absences): ?array
    {
        $stats = $this->dispensary->build($company, $from, $to);

        if ($stats['summary']['cares'] === 0 && $absences['summary']['absences'] === 0) {
            return null;
        }

        return [
            'cares' => $stats['summary']['cares'],
            'employees_seen' => $stats['summary']['employees_seen'],
            'medical_rests' => $stats['summary']['medical_rests'],
            'diagnoses' => collect($stats['diagnoses'])->where('employees', '>=', self::MIN_GROUP)->values()->all(),
            'medical_days' => $absences['summary']['medical_days'],
            'medical_rate' => $absences['summary']['medical_rate'],
        ];
    }

    /**
     * Workers with their evaluation up to date and, when no group is small
     * enough to point to someone, their aptitude.
     *
     * @return array{evaluated: int, workers: int, coverage: float|null, aptitudes: array<string, int>|null}
     */
    private function fitness(Company $company, int $workers): array
    {
        $aptitudes = $company->employees()->working()->femoUpToDate()->get(['id', 'work_aptitude'])
            ->countBy(fn (Employee $employee): string => $employee->work_aptitude->value);
        $evaluated = $aptitudes->sum();

        return [
            'evaluated' => $evaluated,
            'workers' => $workers,
            'coverage' => $workers === 0 ? null : round($evaluated / $workers * 100, 1),
            'aptitudes' => $evaluated > 0 && $aptitudes->min() >= self::MIN_GROUP
                ? collect(WorkAptitude::cases())
                    ->mapWithKeys(fn (WorkAptitude $aptitude) => [$aptitude->label() => $aptitudes->get($aptitude->value, 0)])
                    ->filter()
                    ->all()
                : null,
        ];
    }

    /**
     * Accidents, incidents and possible occupational diseases of the period.
     *
     * @param  array<string, mixed>  $absences
     * @return array{types: array<string, int>, total: int, diseases: int, lost_days: int}
     */
    private function accidents(Company $company, CarbonImmutable $from, CarbonImmutable $to, array $absences): array
    {
        $cases = $this->results($company, DashboardService::ACCIDENTS_ACTIVITY)
            ->filter(fn (SisatResult $case) => $this->happenedBetween($case, $from, $to) && (new AccidentClosure($case))->counts())
            ->countBy(fn (SisatResult $case): string => (string) ($case->data['work_incident'] ?? ''));

        $types = collect(AccidentInvestigationProcedureType::cases())
            ->mapWithKeys(fn (AccidentInvestigationProcedureType $type) => [$type->label() => $cases->get($type->value, 0)]);

        return [
            'types' => $types->all(),
            // Incidents hurt nobody: they are not accidents.
            'total' => $types->sum() - $cases->get(AccidentInvestigationProcedureType::INCIDENT->value, 0),
            'diseases' => $this->results($company, 'occupational-disease-investigation')
                ->filter(fn (SisatResult $case) => $this->happenedBetween($case, $from, $to))
                ->count(),
            'lost_days' => collect($absences['causes'])->firstWhere('cause', AbsenceCause::WORK_ACCIDENT->value)['days'] ?? 0,
        ];
    }

    /**
     * @return Collection<int, SisatResult>
     */
    private function results(Company $company, string $activity): Collection
    {
        return $company->sisatResults()->whereRelation('activity', 'slug', $activity)->orderBy('id')->get();
    }

    private function happenedBetween(SisatResult $case, CarbonImmutable $from, CarbonImmutable $to): bool
    {
        return isset($case->data['date'])
            && CarbonImmutable::parse($case->data['date'])->startOfDay()->betweenIncluded($from, $to);
    }

    /**
     * Summary of the latest risk matrix by type of hazard, and its highest
     * risks. Null without hazards.
     *
     * @return array<string, mixed>|null
     */
    private function risks(?RiskMatrix $matrix): ?array
    {
        if ($matrix === null || $matrix->hazards->isEmpty()) {
            return null;
        }

        $score = fn (Hazard $hazard): int => (int) array_search($hazard->risk_level, HazardRiskLevel::cases(), true);
        $sorted = $matrix->hazards->sortByDesc($score);

        return [
            'version' => $matrix->version,
            'evaluated_on' => $matrix->evaluated_on,
            'total' => $matrix->hazards->count(),
            'types' => collect(HazardType::cases())
                ->map(function (HazardType $type) use ($sorted) {
                    $hazards = $sorted->where('hazard_type', $type);

                    return $hazards->isEmpty() ? null : [
                        'label' => $type->label(),
                        'hazards' => $hazards->count(),
                        'highest' => $hazards->first()->risk_level->label(),
                        'factors' => $hazards->pluck('risk_factor')->unique()->take(4)->implode(', '),
                    ];
                })
                ->filter()
                ->values()
                ->all(),
            'highest' => $sorted->take(self::RISK_ROWS)->map(fn (Hazard $hazard) => [
                'place' => $this->place($hazard),
                'type' => $hazard->hazard_type->label(),
                'factor' => $hazard->risk_factor,
                'level' => $hazard->risk_level->label(),
                'exposed' => $hazard->exposed_workers,
            ])->values()->all(),
        ];
    }

    /**
     * Positions with important or intolerable risks, with their factors.
     *
     * @return array<string, string>
     */
    private function criticalPositions(?RiskMatrix $matrix): array
    {
        return collect($matrix?->hazards)
            ->whereIn('risk_level', [HazardRiskLevel::IMPORTANT, HazardRiskLevel::INTOLERABLE])
            ->groupBy(fn (Hazard $hazard) => $this->place($hazard))
            ->map(fn (Collection $hazards) => $hazards->pluck('risk_factor')->unique()->implode(', '))
            ->all();
    }

    private function place(Hazard $hazard): string
    {
        return $hazard->position?->name ?? $hazard->workspace?->name ?? $hazard->process ?? 'Toda la empresa';
    }

    /**
     * @return list<string>
     */
    private function exposureGroups(Company $company): array
    {
        return $this->results($company, 'exposure-groups-identification')
            ->map(fn (SisatResult $result) => Str::squish((string) ($result->data['item']['name'] ?? '')))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Workers in each vulnerability group today; null when they are too few
     * to show the figure.
     *
     * @return array<string, int|null>
     */
    private function vulnerable(Company $company): array
    {
        return $company->employees()->working()
            ->with(['employeeVulnerability' => fn ($query) => $query->active()->with('vulnerabilityGroup')])
            ->get(['id'])
            ->flatMap(fn (Employee $employee) => $employee->employeeVulnerability->pluck('vulnerabilityGroup.name')->unique())
            ->countBy()
            ->sortKeys()
            ->map(fn (int $employees) => $employees >= self::MIN_GROUP ? $employees : null)
            ->all();
    }

    /**
     * Executed trainings of the ones programmed, or null without any.
     *
     * @param  Collection<int, Training>  $trainings
     */
    private function trainingRate(Collection $trainings): ?float
    {
        return $trainings->isEmpty()
            ? null
            : round($trainings->filter->isExecuted()->count() / $trainings->count() * 100, 1);
    }
}
