<?php

namespace App\Http\Services;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\User;
use App\Modules\ActivityCalculator;
use App\Modules\CompanyCompliance;
use App\Modules\ModuleChecker;
use Illuminate\Support\Collection;

/**
 * Progress of the SISAT of a company: every activity that applies to it with
 * its completion, the average of each module and the global compliance.
 */
class SisatProgressService
{
    public const COMPLETED = 'completed';

    public const IN_PROGRESS = 'in_progress';

    public const PENDING = 'pending';

    /** What the user can do in an activity. */
    public const ACCESS_RECORD = 'record';

    public const ACCESS_VIEW = 'view';

    public const ACCESS_LOCKED = 'locked';

    /**
     * @return array{
     *     progress: float,
     *     summary: array{modules: int, completedModules: int, activities: int, completed: int, inProgress: int, pending: int, notApplicable: int},
     *     modules: list<array<string, mixed>>,
     * }
     */
    public function build(Company $company, User $user): array
    {
        $company->loadMissing('ciiu');
        $modules = $this->modules();

        $moduleRows = $modules
            ->map(fn (SisatModule $module): array => $this->moduleProgress($company, $module, $user))
            ->filter(fn (array $module): bool => $module['activities'] !== [])
            ->values();

        $activities = $moduleRows->flatMap(fn (array $module): array => $module['activities']);

        return [
            'progress' => round(CompanyCompliance::progress($company, $modules), 1),
            'summary' => [
                'modules' => $moduleRows->count(),
                'completedModules' => $moduleRows->where('status', self::COMPLETED)->count(),
                'activities' => $activities->count(),
                'completed' => $activities->where('status', self::COMPLETED)->count(),
                'inProgress' => $activities->where('status', self::IN_PROGRESS)->count(),
                'pending' => $activities->where('status', self::PENDING)->count(),
                'notApplicable' => $moduleRows->sum('notApplicable'),
            ],
            'modules' => $moduleRows->all(),
        ];
    }

    /**
     * The modules with their activities. Each activity gets its module set so
     * the calculator does not query it again.
     *
     * @return Collection<int, SisatModule>
     */
    private function modules(): Collection
    {
        return SisatModule::query()
            ->with(['activities' => fn ($query) => $query->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->each(fn (SisatModule $module) => $module->activities->each(
                fn (SisatActivity $activity) => $activity->setRelation('module', $module)
            ));
    }

    /**
     * Progress of a single module, with its activities that apply to the company.
     *
     * @return array<string, mixed>
     */
    public function module(Company $company, SisatModule $module, User $user): array
    {
        $company->loadMissing('ciiu');
        $module->loadMissing(['activities' => fn ($query) => $query->orderBy('id')]);

        return $this->moduleProgress($company, $module, $user);
    }

    /**
     * @return array<string, mixed>
     */
    private function moduleProgress(Company $company, SisatModule $module, User $user): array
    {
        $applicable = ModuleChecker::activitiesForModule($company, $module);

        $activities = $applicable->map(function (SisatActivity $activity) use ($company, $user): array {
            $progress = round(min(max(ActivityCalculator::calculate($company, $activity), 0), 1) * 100, 1);

            return [
                'id' => $activity->id,
                'name' => $activity->name,
                'slug' => $activity->slug,
                'responsable' => $activity->responsable?->label(),
                'support' => $activity->support?->label(),
                'progress' => $progress,
                'status' => $this->status($progress),
                'access' => $this->access($activity, $user),
            ];
        });

        $progress = $activities->isEmpty() ? 0 : round($activities->avg('progress'), 1);

        return [
            'id' => $module->id,
            'name' => $module->name,
            'slug' => $module->slug,
            'progress' => $progress,
            'status' => $this->status($progress),
            'completed' => $activities->where('status', self::COMPLETED)->count(),
            'notApplicable' => $module->activities->count() - $applicable->count(),
            'activities' => $activities->values()->all(),
        ];
    }

    private function access(SisatActivity $activity, User $user): string
    {
        return match (true) {
            $activity->recordableBy($user) => self::ACCESS_RECORD,
            $activity->viewableBy($user) => self::ACCESS_VIEW,
            default => self::ACCESS_LOCKED,
        };
    }

    private function status(float $progress): string
    {
        return match (true) {
            $progress >= 100 => self::COMPLETED,
            $progress > 0 => self::IN_PROGRESS,
            default => self::PENDING,
        };
    }
}
