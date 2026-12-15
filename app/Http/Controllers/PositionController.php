<?php

namespace App\Http\Controllers;

use App\Http\Requests\PositionRequest;
use App\Http\Services\PositionService;
use App\Models\Position;
use App\Models\Workspace;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PositionController extends Controller
{
    public function __construct(private PositionService $service) {}

    /**
     * Store a new position in the workspace.
     */
    public function store(PositionRequest $request, Workspace $workspace)
    {
        abort_unless($workspace->company_id === CurrentCompany::get($request)?->id, 404);

        $position = $this->service->store($request, $workspace);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cargo {$position->name} creado en {$workspace->name}."]);

        return to_route('workspaces.index');
    }

    /**
     * Rename the position.
     */
    public function update(PositionRequest $request, Workspace $workspace, Position $position)
    {
        abort_unless($workspace->company_id === CurrentCompany::get($request)?->id, 404);

        $position = $this->service->update($request, $position);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cargo {$position->name} actualizado."]);

        return to_route('workspaces.index');
    }

    /**
     * Remove the position from the workspace.
     */
    public function destroy(Request $request, Workspace $workspace, Position $position)
    {
        abort_unless($workspace->company_id === CurrentCompany::get($request)?->id, 404);

        $this->service->destroy($position);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cargo {$position->name} eliminado."]);

        return to_route('workspaces.index');
    }
}
