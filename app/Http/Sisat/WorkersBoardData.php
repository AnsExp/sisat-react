<?php

namespace App\Http\Sisat;

use App\Models\Company;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use App\Support\Boards\Board;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Props of a "workers" board (config/sisat_boards.php): one record per
 * employee with its state, its fields, notes and evidence. With
 * "population" the list is only the employees registered in the activity;
 * without it, the whole payroll. Each activity extends it in
 * App\Http\Sisat\{Module}\{Activity}.
 */
class WorkersBoardData implements ActivityData
{
    public const PER_PAGE = 15;

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $config = Board::config($activity, 'workers');
        $filter = (string) request()->query('filter', 'all');
        $search = trim((string) request()->query('search', ''));

        return [
            'board' => [
                'action' => $config['action'],
                'confidential' => (bool) $config['confidential'],
                'population' => $config['population'],
                'fields' => collect($config['fields'])->map(fn (array $field, string $key) => [
                    'key' => $key,
                    'label' => $field['label'],
                    'type' => ($field['type'] ?? null) === 'date' ? 'date' : 'select',
                    'options' => $field['options'] ?? [],
                ])->values()->all(),
                'states' => collect($config['states'])->map(fn (array $state, string $key) => [
                    'key' => $key,
                    'label' => $state['label'],
                    'tone' => $state['tone'],
                ])->values()->all(),
            ],
            'filters' => ['filter' => $filter, 'search' => $search],
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'counts' => Inertia::defer(fn () => $this->counts($company, $activity, $config), 'board'),
            'workers' => Inertia::defer(fn () => $this->workers($company, $activity, $config, $filter, $search), 'board'),
            'employees' => Inertia::defer(fn () => $company->employees()
                ->working()
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get()
                ->map(fn (Employee $employee) => [
                    'id' => $employee->id,
                    'full_name' => Str::squish($employee->display_name()),
                ]), 'employees'),
        ];
    }

    /**
     * Records of the activity, by employee id.
     *
     * @return Collection<int, SisatResult>
     */
    private function records(Company $company, SisatActivity $activity): Collection
    {
        return Board::records($activity, $company)
            ->filter(fn (SisatResult $record) => isset($record->data['employee']['id']))
            ->keyBy(fn (SisatResult $record) => (int) $record->data['employee']['id']);
    }

    /**
     * Employees of the list: the registered population or the whole payroll.
     *
     * @param  Collection<int, SisatResult>  $records
     * @return Collection<int, Employee>
     */
    private function employees(Company $company, array $config, Collection $records): Collection
    {
        return $company->employees()
            ->working()
            ->with(['position', 'workspace'])
            ->when($config['population'], fn ($query) => $query->whereIn('id', $records->keys()))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    /**
     * How many employees are in each state; "none" are the ones without a
     * record and "all" the whole list.
     *
     * @return array<string, int>
     */
    private function counts(Company $company, SisatActivity $activity, array $config): array
    {
        $records = $this->records($company, $activity);
        $employees = $this->employees($company, $config, $records);
        $states = $employees->map(fn (Employee $employee) => $records->get($employee->id)?->data['state'] ?? 'none');

        return ['all' => $employees->count(), ...$states->countBy()->all()];
    }

    /**
     * The page of employees with their record, filtered by state ("all",
     * "none" or a state key) and by name, id card or position.
     */
    private function workers(Company $company, SisatActivity $activity, array $config, string $filter, string $search): AnonymousResourceCollection
    {
        $records = $this->records($company, $activity);
        $search = mb_strtolower($search);

        $rows = $this->employees($company, $config, $records)
            ->filter(function (Employee $employee) use ($records, $filter) {
                $state = $records->get($employee->id)?->data['state'];

                return match ($filter) {
                    'all' => true,
                    'none' => $state === null,
                    default => $state === $filter,
                };
            })
            ->filter(fn (Employee $employee) => $search === '' || str_contains(
                mb_strtolower($employee->display_name().' '.$employee->id_card.' '.$employee->position?->name),
                $search,
            ))
            ->values();

        $page = Paginator::resolveCurrentPage();
        $lastPage = max(1, (int) ceil($rows->count() / self::PER_PAGE));
        $page = min($page, $lastPage);

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, self::PER_PAGE)->map(fn (Employee $employee) => $this->row($employee, $records->get($employee->id)))->values(),
            $rows->count(),
            self::PER_PAGE,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );

        return JsonResource::collection($paginator->withQueryString());
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Employee $employee, ?SisatResult $record): array
    {
        $data = $record?->data;
        $document = $data['document'] ?? null;

        return [
            'employee' => [
                'id' => $employee->id,
                'full_name' => Str::squish($employee->display_name()),
                'id_card' => Str::mask($employee->id_card, '•', 6),
                'position' => $employee->position?->name,
                'workspace' => $employee->workspace?->name,
            ],
            'record' => $data === null ? null : [
                'id' => $record->id,
                'state' => $data['state'],
                'date' => $data['date'],
                'fields' => $data['fields'] ?? [],
                'notes' => $data['notes'] ?? null,
                'document' => $document === null ? null : [
                    'filename' => $document['filename'],
                    'sha256' => $document['sha256'],
                ],
                'history_count' => count($data['history'] ?? []),
            ],
        ];
    }
}
