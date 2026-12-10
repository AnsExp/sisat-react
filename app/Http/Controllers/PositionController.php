<?php

namespace App\Http\Controllers;

use App\Http\Requests\PositionRequest;
use App\Http\Services\PositionService;
use App\Models\Company;
use App\Models\Position;
use App\Models\Workspace;
use Inertia\Inertia;

class PositionController extends Controller
{
    public function __construct(private PositionService $service) {}

    /**
     * Store a new position in the workspace.
     */
    public function store(PositionRequest $request, Company $company, Workspace $workspace)
    {
        $position = $this->service->store($request, $workspace);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cargo {$position->name} creado en {$workspace->name}."]);

        return to_route('workspaces.index', $company);
    }

    /**
     * Rename the position.
     */
    public function update(PositionRequest $request, Company $company, Workspace $workspace, Position $position)
    {
        $position = $this->service->update($request, $position);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cargo {$position->name} actualizado."]);

        return to_route('workspaces.index', $company);
    }

    /**
     * Remove the position from the workspace.
     */
    public function destroy(Company $company, Workspace $workspace, Position $position)
    {
        $this->service->destroy($position);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cargo {$position->name} eliminado."]);

        return to_route('workspaces.index', $company);
    }
}
