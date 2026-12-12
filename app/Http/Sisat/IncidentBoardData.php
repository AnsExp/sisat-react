<?php

namespace App\Http\Sisat;

use App\Enums\Concerns\CaseFlow;
use App\Http\Resources\WorkIncidentResource;
use App\Models\Company;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use BackedEnum;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Props of a board of incidents: the cases of the employees, one column per
 * stage. Each activity extends it in App\Http\Sisat\{Module}\{Activity}.
 */
abstract class IncidentBoardData implements ActivityData
{
    /** Cases per page in each column. */
    private const PER_PAGE = 5;

    /**
     * @return class-string<CaseFlow>
     */
    abstract protected function stages(): string;

    /**
     * Enum with the types of case, which has a label().
     *
     * @return class-string<BackedEnum>
     */
    abstract protected function types(): string;

    /**
     * @return class-string<WorkIncidentResource>
     */
    protected function resource(): string
    {
        return WorkIncidentResource::class;
    }

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $columns = [];

        foreach ($this->stages()::cases() as $stage) {
            $columns[self::columnProp($stage)] = Inertia::defer(fn () => $this->casesIn($company, $activity, $stage), 'board');
        }

        return [
            'stages' => array_map(fn (CaseFlow $stage) => [
                'value' => $stage->value,
                'label' => $stage->label(),
                'plural_label' => $stage->pluralLabel(),
                'detail_hint' => $stage->detailHint(),
            ], $this->stages()::cases()),
            'work_incident_types' => array_map(fn (BackedEnum $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ], $this->types()::cases()),
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'totals' => Inertia::defer(fn () => $this->stageTotals($company, $activity), 'board'),
            'employees' => Inertia::defer(fn () => $company->employees()
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get()
                ->map(fn (Employee $employee) => [
                    'id' => $employee->id,
                    'full_name' => Str::squish($employee->display_name()),
                ]), 'employees'),
            ...$columns,
        ];
    }

    /**
     * Name of the prop with the cases of a column, also used as the prefix
     * of its page parameter, so each column paginates on its own.
     */
    public static function columnProp(CaseFlow $stage): string
    {
        return "{$stage->value}_cases";
    }

    /**
     * Cases in the stage, from the most recently registered. The order only
     * depends on the registration, so a case does not move when it changes.
     * When the last case of the page moved to another stage, the last page
     * with cases is shown.
     */
    private function casesIn(Company $company, SisatActivity $activity, CaseFlow $stage): AnonymousResourceCollection
    {
        $query = $activity->results()
            ->where('company_id', $company->id)
            ->where('data->status', $stage->value)
            ->latest()
            ->latest('id');

        $pageName = self::columnProp($stage).'_page';
        $cases = (clone $query)->paginate(self::PER_PAGE, pageName: $pageName);

        if ($cases->currentPage() > $cases->lastPage()) {
            $cases = (clone $query)->paginate(self::PER_PAGE, pageName: $pageName, page: $cases->lastPage());
        }

        $this->loadEmployees($cases);

        return $this->resource()::collection($cases->withQueryString());
    }

    /**
     * Sets the employee of each case of the page with a single query.
     */
    private function loadEmployees(LengthAwarePaginator $cases): void
    {
        $employees = Employee::query()
            ->whereIn('id', $cases->getCollection()->pluck('data.employee.id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $cases->getCollection()->each(fn (SisatResult $case) => $case->setRelation(
            'employee',
            $employees->get($case->data['employee']['id'] ?? null),
        ));
    }

    /**
     * How many cases reached each stage, cumulatively: an analyzed case also
     * counts as registered and classified.
     *
     * @return array<string, int>
     */
    private function stageTotals(Company $company, SisatActivity $activity): array
    {
        $currentStages = $activity->results()
            ->where('company_id', $company->id)
            ->get(['data'])
            ->map(fn (SisatResult $case) => $this->stages()::tryFrom($case->data['status'] ?? ''))
            ->filter();

        $totals = [];

        foreach ($this->stages()::cases() as $stage) {
            $totals[$stage->value] = $currentStages->filter(fn (CaseFlow $current) => $current->hasReached($stage))->count();
        }

        return $totals;
    }
}
