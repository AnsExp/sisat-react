<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeListRequest;
use App\Http\Requests\FemoRequest;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\VulnerabilityGroupResource;
use App\Http\Resources\WorkspaceResource;
use App\Http\Services\FemoService;
use App\Http\Services\ZipService;
use App\Models\Employee;
use App\Models\VulnerabilityGroup;
use App\Support\CurrentCompany;
use Inertia\Inertia;

class FemoController extends Controller
{
    public function __construct(private FemoService $service) {}

    /**
     * Display a listing of the resource.
     */
    public function index(EmployeeListRequest $request)
    {
        $company = CurrentCompany::get($request);
        $company->load('ciiu');
        $filters = $request->filters();

        return Inertia::render('femo/index', [
            'filters' => $filters,
            'workspaces' => WorkspaceResource::collection(
                $company->workspaces()
                    ->with(['positions' => fn ($query) => $query->orderBy('name')])
                    ->orderBy('name')
                    ->get()
            )->resolve(),
            'data' => Inertia::defer(fn () => EmployeeResource::collection(
                $company
                    ->employees()
                    ->working()
                    ->with(['workspace', 'position'])
                    ->withLastFemo()
                    ->filter($filters)
                    ->paginate(config('app.page_limit'))
                    ->withQueryString(),
            )),
        ]);
    }

    /**
     * Show the form for creating a new resource. The priority care groups are
     * the vulnerability groups of the catalog; the employee's are the ones in
     * force today, taken from the database and not editable in the form.
     */
    public function form(Employee $employee)
    {
        abort_unless($employee->company_id === CurrentCompany::get()?->id, 404);

        return Inertia::render('femo/form', [
            'employee' => EmployeeResource::make($employee->load([
                'workspace',
                'position',
                'ciuo',
                'employeeVulnerability' => fn ($query) => $query->active(),
            ]))->resolve(),
            'vulnerabilityGroups' => VulnerabilityGroupResource::collection(
                VulnerabilityGroup::query()->orderBy('name')->get()
            )->resolve(),
        ]);
    }

    /**
     * Saves the PDF of the evaluation as a document of the employee and
     * downloads it.
     */
    public function store(FemoRequest $request, Employee $employee)
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);

        $documents = $this->service->store(
            $employee,
            $request->safe()->except('worker_signature'),
            $request->validated('worker_signature'),
        );

        return ZipService::download($documents, "femo-{$employee->id_card}.zip");
    }
}
