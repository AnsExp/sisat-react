<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeDocumentType;
use App\Http\Requests\DismissEmployeeRequest;
use App\Http\Requests\EmployeeImportRequest;
use App\Http\Requests\EmployeeListRequest;
use App\Http\Requests\EmployeeRequest;
use App\Http\Requests\EmployeeVulnerabilityRequest;
use App\Http\Resources\AbsenceResource;
use App\Http\Resources\CiuoResource;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\PositionResource;
use App\Http\Resources\VulnerabilityGroupResource;
use App\Http\Resources\WorkspaceResource;
use App\Http\Services\AbsenceService;
use App\Http\Services\EmployeeDashboardService;
use App\Http\Services\EmployeeImportService;
use App\Http\Services\EmployeeService;
use App\Http\Services\EmployeeTimelineService;
use App\Models\Ciuo;
use App\Models\Employee;
use App\Models\VulnerabilityGroup;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\OptionalProp;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $service) {}

    /**
     * Display a listing of the resource.
     */
    public function index(EmployeeListRequest $request)
    {
        $company = CurrentCompany::get($request);
        $filters = $request->filters();

        return Inertia::render('employees/index', [
            'company' => CompanyResource::make($company)->resolve(),
            'filters' => $filters,
            'workspaces' => WorkspaceResource::collection(
                $company->workspaces()
                    ->with(['positions' => fn ($query) => $query->orderBy('name')])
                    ->orderBy('name')
                    ->get()
            )->resolve(),
            'ciuos' => $this->ciuoSearchResults($request),
            'vulnerabilityGroups' => $this->vulnerabilityGroups(),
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
                    ->withLastFemo()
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
    public function dashboard(EmployeeListRequest $request, EmployeeDashboardService $dashboard)
    {
        $company = CurrentCompany::get();
        $listFilters = $request->filters();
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
     * Store a newly created resource in storage.
     */
    public function store(EmployeeRequest $request)
    {
        $company = CurrentCompany::get();
        $employee = $this->service->store($request, $company);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Empleado {$employee->first_name} {$employee->last_name} creado."]);

        return to_route('employees.index');
    }

    /**
     * Import the employees of the company from a CSV file.
     */
    public function import(EmployeeImportRequest $request, EmployeeImportService $importer)
    {
        $company = CurrentCompany::get();
        $importedCount = $importer->import($company, $request->file('file'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$importedCount} empleados importados."]);

        return to_route('employees.index');
    }

    /**
     * Most recent absences shown on the employee page.
     */
    private const LATEST_ABSENCES = 5;

    /**
     * Display the specified resource, with its absences when the user can
     * read them.
     */
    public function show(Employee $employee, Request $request, AbsenceService $absences, EmployeeTimelineService $timeline)
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);

        return Inertia::render('employees/show', [
            'employee' => EmployeeResource::make(
                $employee->load(['workspace', 'position', 'ciuo', 'currentVulnerability', 'documents' => fn ($query) => $query->visibleIn($employee->company, $request->user())->latest()])->loadLastFemo()
            )->resolve(),
            'workspaces' => WorkspaceResource::collection(
                $employee->company->workspaces()
                    ->with(['positions' => fn ($query) => $query->orderBy('name')])
                    ->orderBy('name')
                    ->get()
            )->resolve(),
            'ciuos' => $this->ciuoSearchResults($request),
            'vulnerabilityGroups' => $this->vulnerabilityGroups(),
            'absences' => $request->user()->can('read.absences') ? [
                'summary' => $absences->yearSummary($employee),
                'latest' => AbsenceResource::collection(
                    $employee->absence()
                        ->orderByDesc('starts_on')
                        ->orderByDesc('id')
                        ->limit(self::LATEST_ABSENCES)
                        ->get()
                )->resolve(),
            ] : null,
            'timeline' => Inertia::defer(fn () => $timeline->build($employee, $request->user())),
            'documentTypes' => EmployeeDocumentType::options($request->user()),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EmployeeRequest $request, Employee $employee)
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);

        $employee = $this->service->update($request, $employee);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Empleado {$employee->first_name} {$employee->last_name} actualizado."]);

        return to_route('employees.show', $employee->key);
    }

    /**
     * Updates the vulnerability group of the employee, apart from the
     * personal data.
     */
    public function vulnerability(EmployeeVulnerabilityRequest $request, Employee $employee)
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);

        $this->service->updateVulnerability($employee, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Grupo vulnerable de {$employee->first_name} {$employee->last_name} actualizado."]);

        return to_route('employees.show', $employee->key);
    }

    /**
     * Occupations (CIUO) that match the `ciuo` query by code or title, loaded
     * only when the employee form asks for them.
     */
    private function ciuoSearchResults(Request $request): OptionalProp
    {
        return Inertia::optional(fn () => CiuoResource::collection(
            Ciuo::search($request->string('ciuo')->trim()->value())
        )->resolve());
    }

    /**
     * The vulnerability groups of the catalog, by name, for the employee form.
     *
     * @return list<array<string, mixed>>
     */
    private function vulnerabilityGroups(): array
    {
        return VulnerabilityGroupResource::collection(VulnerabilityGroup::query()->orderBy('name')->get())->resolve();
    }

    /**
     * Dismisses the employee: they leave the company's list and metrics,
     * and keep their record.
     */
    public function dismiss(DismissEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);

        $this->service->dismiss($employee, $request->validated('fired_at'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$employee->display_name()} fue despedido de la empresa."]);

        return to_route('employees.show', $employee);
    }

    /**
     * Readmits a dismissed employee: they work in the company again.
     */
    public function readmit(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);

        $this->service->readmit($employee);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$employee->display_name()} fue readmitido en la empresa."]);

        return to_route('employees.show', $employee);
    }
}
