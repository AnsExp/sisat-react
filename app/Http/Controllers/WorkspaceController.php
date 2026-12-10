<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkspaceRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\WorkspaceResource;
use App\Http\Services\WorkspaceService;
use App\Models\Company;
use App\Models\Workspace;
use Inertia\Inertia;

class WorkspaceController extends Controller
{
    public function __construct(private WorkspaceService $service) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Company $company)
    {
        $workspaces = $company->workspaces()
            ->withCount(['employees', 'positions'])
            ->with(['positions' => fn ($query) => $query->withCount('employees')->orderBy('name')])
            ->orderBy('name')
            ->get();

        return Inertia::render('workspaces/index', [
            'company' => CompanyResource::make($company)->resolve(),
            'workspaces' => WorkspaceResource::collection($workspaces)->resolve(),
            'employeesCount' => $company->employees()->count(),
            'unassignedEmployeesCount' => $company->employees()->whereNull('workspace_id')->count(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(WorkspaceRequest $request, Company $company)
    {
        $workspace = $this->service->store($request, $company);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Área {$workspace->name} creada."]);

        return to_route('workspaces.index', $company);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(WorkspaceRequest $request, Company $company, Workspace $workspace)
    {
        $workspace = $this->service->update($request, $workspace);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Área {$workspace->name} actualizada."]);

        return to_route('workspaces.index', $company);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Company $company, Workspace $workspace)
    {
        $this->service->destroy($workspace);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Área {$workspace->name} eliminada."]);

        return to_route('workspaces.index', $company);
    }
}
