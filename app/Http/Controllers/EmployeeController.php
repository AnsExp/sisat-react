<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeImportRequest;
use App\Http\Requests\EmployeeRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\PositionResource;
use App\Http\Resources\WorkspaceResource;
use App\Http\Service\EmployeeImportService;
use App\Http\Service\EmployeeService;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $service) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Company $company, Request $request)
    {
        return Inertia::render('employees/index', [
            'company' => CompanyResource::make($company)->resolve(),
            'workspaces' => Inertia::optional(fn () => WorkspaceResource::collection(
                $company->workspaces()->orderBy('name')->get()
            )->resolve()),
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
                    ->orderBy('first_name')
                    ->paginate(config('app.page_limit')),
            )),
        ]);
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
