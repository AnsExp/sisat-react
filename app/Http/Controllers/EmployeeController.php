<?php

namespace App\Http\Controllers;

use App\Enums\Gender;
use App\Http\Requests\EmployeeImportRequest;
use App\Http\Requests\EmployeeRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\PositionResource;
use App\Http\Resources\WorkspaceResource;
use App\Http\Services\EmployeeDashboardService;
use App\Http\Services\EmployeeImportService;
use App\Http\Services\EmployeeService;
use App\Models\Company;
use App\Models\Employee;
use App\Models\VulnerabilityGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $service) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Company $company, Request $request)
    {
        $filters = $this->listFilters($request);

        return Inertia::render('employees/index', [
            'company' => CompanyResource::make($company)->resolve(),
            'filters' => $filters,
            'workspaces' => WorkspaceResource::collection(
                $company->workspaces()
                    ->with(['positions' => fn ($query) => $query->orderBy('name')])
                    ->orderBy('name')
                    ->get()
            )->resolve(),
            'positions' => Inertia::optional(fn () => $request->filled('workspace')
                ? PositionResource::collection(
                    $company->workspaces()
                        ->findOrFail($request->integer('workspace'))
                        ->positions()
                        ->orderBy('name')
                        ->get()
                )->resolve()
                : []),
            'data' => Inertia::defer(fn () => EmployeeResource::collection(
                $company
                    ->employees()
                    ->with(['workspace', 'position'])
                    ->filter($filters)
                    ->paginate(config('app.page_limit'))
                    ->withQueryString(),
            )),
        ]);
    }

    /**
     * Summary of the employees of the company, segmented by workspace,
     * position, gender, age group and vulnerability group.
     */
    public function dashboard(Company $company, Request $request, EmployeeDashboardService $dashboard)
    {
        $listFilters = $this->listFilters($request);
        $vulnerabilityGroupId = filter_var($request->query('vulnerability_group_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        $filters = [
            'workspace_id' => $listFilters['workspace_id'],
            'position_id' => $listFilters['position_id'],
            'gender' => $listFilters['gender'],
            'min_age' => $listFilters['min_age'],
            'max_age' => $listFilters['max_age'],
            'vulnerability_group_id' => $vulnerabilityGroupId ?: null,
        ];

        return Inertia::render('employees/dashboard', [
            'company' => CompanyResource::make($company)->resolve(),
            'filters' => $filters,
            'workspaces' => WorkspaceResource::collection(
                $company->workspaces()
                    ->with(['positions' => fn ($query) => $query->orderBy('name')])
                    ->orderBy('name')
                    ->get()
            )->resolve(),
            'vulnerabilityGroups' => VulnerabilityGroup::query()->orderBy('name')->get(['id', 'name']),
            'stats' => Inertia::defer(fn () => $dashboard->build($company, $filters)),
        ]);
    }

    /**
     * Reads the filters of the employees list from the query string. Invalid
     * values are ignored instead of failing the request.
     *
     * @return array{
     *     search: string|null,
     *     workspace_id: int|null,
     *     position_id: int|null,
     *     gender: string|null,
     *     min_age: int|null,
     *     max_age: int|null,
     *     sort: string,
     *     direction: string,
     * }
     */
    private function listFilters(Request $request): array
    {
        $positiveInteger = fn (string $key): ?int => filter_var(
            $request->query($key),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        ) ?: null;

        $age = function (string $key) use ($request): ?int {
            $age = filter_var($request->query($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 120]]);

            return $age === false ? null : $age;
        };

        $sort = $request->query('sort');

        return [
            'search' => Str::limit(trim((string) $request->query('search')), 100, '') ?: null,
            'workspace_id' => $positiveInteger('workspace_id'),
            'position_id' => $positiveInteger('position_id'),
            'gender' => Gender::tryFrom((string) $request->query('gender'))?->value,
            'min_age' => $age('min_age'),
            'max_age' => $age('max_age'),
            'sort' => in_array($sort, Employee::SORTABLE, true) ? $sort : 'name',
            'direction' => $request->query('direction') === 'desc' ? 'desc' : 'asc',
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EmployeeRequest $request, Company $company)
    {
        $employee = $this->service->store($request, $company);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Empleado {$employee->first_name} {$employee->last_name} creado."]);

        return to_route('employees.index', $company);
    }

    /**
     * Import the employees of the company from a CSV file.
     */
    public function import(EmployeeImportRequest $request, Company $company, EmployeeImportService $importer)
    {
        $importedCount = $importer->import($company, $request->file('file'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$importedCount} empleados importados."]);

        return to_route('employees.index', $company);
    }

    /**
     * Display the specified resource.
     */
    public function show(Company $company, Employee $employee)
    {
        return Inertia::render('employees/show', [
            'company' => CompanyResource::make($company)->resolve(),
            'employee' => EmployeeResource::make(
                $employee->load(['workspace', 'position', 'documents' => fn ($query) => $query->latest()])
            )->resolve(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Employee $employee)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Employee $employee)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Employee $employee)
    {
        $company = $employee->company;
        $this->service->destroy($employee);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$employee->display_name()} fue eliminado."]);

        return to_route('employees.index', $company);
    }
}
