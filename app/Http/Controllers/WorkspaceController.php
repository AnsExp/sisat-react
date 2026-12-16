<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkspaceRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\WorkspaceResource;
use App\Http\Services\WorkspaceService;
use App\Models\Workspace;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WorkspaceController extends Controller
{
    public function __construct(private WorkspaceService $service) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $company = CurrentCompany::get();
        $workspaces = $company->workspaces()
            ->withCount(['employees' => fn ($query) => $query->working(), 'positions'])
            ->with(['positions' => fn ($query) => $query->withCount(['employees' => fn ($query) => $query->working()])->orderBy('name')])
            ->orderBy('name')
            ->get();

        return Inertia::render('workspaces/index', [
            'company' => CompanyResource::make($company)->resolve(),
            'workspaces' => WorkspaceResource::collection($workspaces)->resolve(),
            'employeesCount' => $company->employees()->working()->count(),
            'unassignedEmployeesCount' => $company->employees()->working()->whereNull('workspace_id')->count(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(WorkspaceRequest $request)
    {
        $company = CurrentCompany::get($request);
        $workspace = $this->service->store($request, $company);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Área {$workspace->name} creada."]);

        return to_route('workspaces.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(WorkspaceRequest $request, Workspace $workspace)
    {
        abort_unless($workspace->company_id === CurrentCompany::get($request)?->id, 404);

        $workspace = $this->service->update($request, $workspace);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Área {$workspace->name} actualizada."]);

        return to_route('workspaces.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Workspace $workspace)
    {
        abort_unless($workspace->company_id === CurrentCompany::get($request)?->id, 404);

        $this->service->destroy($workspace);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Área {$workspace->name} eliminada."]);

        return to_route('workspaces.index');
    }
}
