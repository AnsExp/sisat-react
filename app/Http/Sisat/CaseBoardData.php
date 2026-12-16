<?php

namespace App\Http\Sisat;

use App\Http\Resources\CaseResource;
use App\Models\Company;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use App\Support\Boards\Board;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Props of a "cases" board (config/sisat_boards.php): the cases of the
 * activity, one column per stage. Each activity extends it in
 * App\Http\Sisat\{Module}\{Activity}.
 */
class CaseBoardData implements ActivityData
{
    /** Cases per page in each column. */
    private const PER_PAGE = 5;

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $config = Board::config($activity, 'cases');

        return [
            'board' => [
                'item' => $config['item'],
                'employee' => $this->hasEmployee($activity),
                'employee_label' => $config['employee_label'] ?? 'Trabajador',
                'types' => $this->typeOptions($activity),
            ],
            ...$this->boardProps($company, $activity),
        ];
    }

    /**
     * Stages of the board, in the order of the flow.
     *
     * @return list<array{value: string, label: string, plural_label: string, detail_hint: string}>
     */
    protected function stageOptions(SisatActivity $activity): array
    {
        return collect(Board::config($activity, 'cases')['stages'])
            ->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
                'plural_label' => $label,
                'detail_hint' => 'Qué se hizo en esta etapa',
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function typeOptions(SisatActivity $activity): array
    {
        return collect(Board::config($activity, 'cases')['types'])
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /**
     * Whether each case belongs to an employee.
     */
    protected function hasEmployee(SisatActivity $activity): bool
    {
        return Board::config($activity, 'cases')['employee'];
    }

    /**
     * @return class-string<CaseResource>
     */
    protected function resource(): string
    {
        return CaseResource::class;
    }

    /**
     * Props that do not depend on where the stages and the types come from.
     *
     * @return array<string, mixed>
     */
    protected function boardProps(Company $company, SisatActivity $activity): array
    {
        $stages = $this->stageOptions($activity);
        $stageValues = array_column($stages, 'value');
        $columns = [];

        foreach ($stageValues as $stage) {
            $columns[self::columnProp($stage)] = Inertia::defer(fn () => $this->casesIn($company, $activity, $stage), 'board');
        }

        return [
            'stages' => $stages,
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'totals' => Inertia::defer(fn () => $this->stageTotals($company, $activity, $stageValues), 'board'),
            'employees' => Inertia::defer(fn () => $this->hasEmployee($activity) ? $this->employees($company) : [], 'employees'),
            ...$columns,
        ];
    }

    /**
     * Name of the prop with the cases of a column, also used as the prefix
     * of its page parameter, so each column paginates on its own.
     */
    private static function columnProp(string $stage): string
    {
        return "{$stage}_cases";
    }

    /**
     * @return Collection<int, array{id: int, full_name: string}>
     */
    private function employees(Company $company): Collection
    {
        return $company->employees()
            ->working()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'full_name' => Str::squish($employee->display_name()),
            ]);
    }

    /**
     * Cases in the stage, from the most recently registered. The order only
     * depends on the registration, so a case does not move when it changes.
     * When the last case of the page moved to another stage, the last page
     * with cases is shown.
     */
    private function casesIn(Company $company, SisatActivity $activity, string $stage): AnonymousResourceCollection
    {
        $query = $activity->results()
            ->where('company_id', $company->id)
            ->where('data->status', $stage)
            ->latest()
            ->latest('id');

        $pageName = self::columnProp($stage).'_page';
        $cases = (clone $query)->paginate(self::PER_PAGE, pageName: $pageName);

        if ($cases->currentPage() > $cases->lastPage()) {
            $cases = (clone $query)->paginate(self::PER_PAGE, pageName: $pageName, page: $cases->lastPage());
        }

        $this->loadRelations($cases, $activity);

        return $this->resource()::collection($cases->withQueryString());
    }

    /**
     * Sets the activity and the employee of each case of the page, with a
     * single query.
     */
    private function loadRelations(LengthAwarePaginator $cases, SisatActivity $activity): void
    {
        $employees = Employee::query()
            ->whereIn('id', $cases->getCollection()->pluck('data.employee.id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $cases->getCollection()->each(fn (SisatResult $case) => $case
            ->setRelation('activity', $activity)
            ->setRelation('employee', $employees->get($case->data['employee']['id'] ?? null)));
    }

    /**
     * How many cases reached each stage, cumulatively: a case also counts in
     * the stages before its own.
     *
     * @param  list<string>  $stages
     * @return array<string, int>
     */
    private function stageTotals(Company $company, SisatActivity $activity, array $stages): array
    {
        $positions = Board::records($activity, $company)
            ->map(fn (SisatResult $case) => array_search($case->data['status'] ?? null, $stages, true))
            ->reject(fn (int|false $position) => $position === false);

        return collect($stages)
            ->mapWithKeys(fn (string $stage, int $index) => [
                $stage => $positions->filter(fn (int $position) => $position >= $index)->count(),
            ])
            ->all();
    }
}
