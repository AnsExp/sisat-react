<?php

namespace App\Http\Services;

use App\Enums\Gender;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\VulnerabilityGroup;
use Illuminate\Support\Collection;

/**
 * Builds the employees dashboard of a company: a summary of the filtered
 * group of people and its breakdowns by workspace, position, gender, age
 * group and vulnerability group.
 *
 * Every breakdown applies all the filters except its own dimension (cross
 * filtering), so the selected bar can be compared with the others.
 */
class EmployeeDashboardService
{
    /**
     * Age groups as [key, label, min age, max age].
     *
     * @var list<array{0: string, 1: string, 2: int, 3: int}>
     */
    public const AGE_GROUPS = [
        ['under-25', 'Menos de 25', 0, 24],
        ['25-34', '25 a 34', 25, 34],
        ['35-44', '35 a 44', 35, 44],
        ['45-54', '45 a 54', 45, 54],
        ['55-64', '55 a 64', 55, 64],
        ['65-plus', '65 o más', 65, 120],
    ];

    private const TOP_POSITIONS = 10;

    /**
     * @param  array{
     *     workspace_id: int|null,
     *     position_id: int|null,
     *     gender: string|null,
     *     min_age: int|null,
     *     max_age: int|null,
     *     vulnerability_group_id: int|null,
     * }  $filters
     * @return array<string, mixed>
     */
    public function build(Company $company, array $filters): array
    {
        $people = $this->people($company);
        $filtered = $this->apply($people, $filters);

        return [
            'summary' => $this->summary($people, $filtered),
            'byWorkspace' => $this->byWorkspace($company, $this->apply($people, $filters, except: ['workspace_id', 'position_id'])),
            'byPosition' => $this->byPosition($company, $this->apply($people, $filters, except: ['position_id'])),
            'byGender' => $this->byGender($this->apply($people, $filters, except: ['gender'])),
            'byAgeGroup' => $this->byAgeGroup($this->apply($people, $filters, except: ['min_age', 'max_age'])),
            'byVulnerability' => $this->byVulnerability($this->apply($people, $filters, except: ['vulnerability_group_id'])),
        ];
    }

    /**
     * The employees of the company with only the fields the dashboard uses.
     *
     * @return Collection<int, array{workspace_id: int|null, position_id: int|null, gender: string|null, age: int|null, vulnerability_group_ids: list<int>}>
     */
    private function people(Company $company): Collection
    {
        $vulnerabilities = EmployeeVulnerability::query()
            ->active()
            ->whereIn('employee_id', $company->employees()->working()->select('id'))
            ->get(['employee_id', 'vulnerability_group_id'])
            ->groupBy('employee_id')
            ->map(fn (Collection $rows): array => $rows->pluck('vulnerability_group_id')->map(fn ($id): int => (int) $id)->unique()->values()->all());

        return $company->employees()
            ->working()
            ->get(['id', 'workspace_id', 'position_id', 'gender', 'birthday'])
            ->map(fn (Employee $employee): array => [
                'workspace_id' => $employee->workspace_id === null ? null : (int) $employee->workspace_id,
                'position_id' => $employee->position_id === null ? null : (int) $employee->position_id,
                'gender' => $employee->gender?->value,
                'age' => $employee->birthday?->age,
                'vulnerability_group_ids' => $vulnerabilities->get($employee->id, []),
            ]);
    }

    /**
     * Keeps the people that match the filters, skipping the given ones.
     *
     * @param  Collection<int, array<string, mixed>>  $people
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $except
     * @return Collection<int, array<string, mixed>>
     */
    private function apply(Collection $people, array $filters, array $except = []): Collection
    {
        $active = fn (string $key): bool => ! in_array($key, $except, true) && $filters[$key] !== null;

        return $people->filter(fn (array $person): bool => (! $active('workspace_id') || $person['workspace_id'] === $filters['workspace_id'])
            && (! $active('position_id') || $person['position_id'] === $filters['position_id'])
            && (! $active('gender') || $person['gender'] === $filters['gender'])
            && (! $active('min_age') || ($person['age'] !== null && $person['age'] >= $filters['min_age']))
            && (! $active('max_age') || ($person['age'] !== null && $person['age'] <= $filters['max_age']))
            && (! $active('vulnerability_group_id') || in_array($filters['vulnerability_group_id'], $person['vulnerability_group_ids'], true))
        )->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $people
     * @param  Collection<int, array<string, mixed>>  $filtered
     * @return array<string, int|float|null>
     */
    private function summary(Collection $people, Collection $filtered): array
    {
        $ages = $filtered->pluck('age')->filter(fn (?int $age): bool => $age !== null);

        return [
            'companyEmployees' => $people->count(),
            'employees' => $filtered->count(),
            'averageAge' => $ages->isEmpty() ? null : round($ages->avg(), 1),
            'women' => $filtered->where('gender', Gender::FEMALE->value)->count(),
            'men' => $filtered->where('gender', Gender::MALE->value)->count(),
            'vulnerable' => $filtered->filter(fn (array $person): bool => $person['vulnerability_group_ids'] !== [])->count(),
            'withoutWorkspace' => $filtered->whereNull('workspace_id')->count(),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $people
     * @return list<array{key: string, id: int|null, label: string, employees: int}>
     */
    private function byWorkspace(Company $company, Collection $people): array
    {
        $counts = $people->countBy(fn (array $person): string => (string) $person['workspace_id']);

        $rows = $company->workspaces()->orderBy('name')->get(['id', 'name'])
            ->map(fn ($workspace): array => [
                'key' => (string) $workspace->id,
                'id' => $workspace->id,
                'label' => $workspace->name,
                'employees' => $counts->get((string) $workspace->id, 0),
            ]);

        if ($counts->has('')) {
            $rows->push(['key' => 'none', 'id' => null, 'label' => 'Sin área', 'employees' => $counts->get('')]);
        }

        return $rows->sortByDesc('employees')->values()->all();
    }

    /**
     * The positions with more employees; the rest are added up in "Otros".
     *
     * @param  Collection<int, array<string, mixed>>  $people
     * @return list<array{key: string, id: int|null, workspaceId: int|null, label: string, workspace: string|null, employees: int}>
     */
    private function byPosition(Company $company, Collection $people): array
    {
        $counts = $people->whereNotNull('position_id')->countBy('position_id');

        $positions = $company->workspaces()
            ->with('positions:id,name,workspace_id')
            ->get(['id', 'name'])
            ->flatMap(fn ($workspace) => $workspace->positions->map(fn ($position): array => [
                'key' => (string) $position->id,
                'id' => $position->id,
                'workspaceId' => $workspace->id,
                'label' => $position->name,
                'workspace' => $workspace->name,
                'employees' => $counts->get($position->id, 0),
            ]))
            ->filter(fn (array $row): bool => $row['employees'] > 0)
            ->sortByDesc('employees')
            ->values();

        $rows = $positions->take(self::TOP_POSITIONS);
        $othersCount = $positions->skip(self::TOP_POSITIONS)->sum('employees');

        if ($othersCount > 0) {
            $rows->push(['key' => 'others', 'id' => null, 'workspaceId' => null, 'label' => 'Otros cargos', 'workspace' => null, 'employees' => $othersCount]);
        }

        return $rows->values()->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $people
     * @return list<array{key: string, label: string, employees: int}>
     */
    private function byGender(Collection $people): array
    {
        $counts = $people->countBy(fn (array $person): string => $person['gender'] ?? 'unspecified');

        $rows = collect(Gender::cases())->map(fn (Gender $gender): array => [
            'key' => $gender->value,
            'label' => $gender->label(),
            'employees' => $counts->get($gender->value, 0),
        ]);

        if ($counts->has('unspecified')) {
            $rows->push(['key' => 'unspecified', 'label' => 'No especificado', 'employees' => $counts->get('unspecified')]);
        }

        return $rows->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $people
     * @return list<array{key: string, label: string, min: int, max: int, employees: int}>
     */
    private function byAgeGroup(Collection $people): array
    {
        return collect(self::AGE_GROUPS)->map(fn (array $group): array => [
            'key' => $group[0],
            'label' => $group[1],
            'min' => $group[2],
            'max' => $group[3],
            'employees' => $people->filter(fn (array $person): bool => $person['age'] !== null
                && $person['age'] >= $group[2]
                && $person['age'] <= $group[3]
            )->count(),
        ])->all();
    }

    /**
     * Employees in force in each vulnerability group. A person can be in
     * several groups.
     *
     * @param  Collection<int, array<string, mixed>>  $people
     * @return list<array{key: string, id: int, label: string, employees: int}>
     */
    private function byVulnerability(Collection $people): array
    {
        $counts = $people->pluck('vulnerability_group_ids')->flatten()->countBy();

        return VulnerabilityGroup::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (VulnerabilityGroup $group): array => [
                'key' => (string) $group->id,
                'id' => $group->id,
                'label' => $group->name,
                'employees' => $counts->get($group->id, 0),
            ])
            ->sortByDesc('employees')
            ->values()
            ->all();
    }
}
