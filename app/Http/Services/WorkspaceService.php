<?php

namespace App\Http\Services;

use App\Http\Requests\WorkspaceRequest;
use App\Models\Company;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @mixin Workspace
 */
class WorkspaceService
{
    public function store(WorkspaceRequest $request, Company $company): Workspace
    {
        return DB::transaction(function () use ($request, $company) {
            return $company->workspaces()->create([
                'name' => $request->input('name'),
            ]);
        });
    }

    public function update(WorkspaceRequest $request, Workspace $workspace): Workspace
    {
        return DB::transaction(function () use ($request, $workspace) {
            $workspace->update([
                'name' => $request->input('name'),
            ]);

            return $workspace;
        });
    }

    /**
     * Deletes the workspace and its positions. A workspace with employees
     * can not be deleted.
     *
     * @throws ValidationException
     */
    public function destroy(Workspace $workspace): void
    {
        if ($workspace->employees()->exists()) {
            throw ValidationException::withMessages([
                'workspace' => "El área {$workspace->name} tiene empleados asignados. Reubícalos antes de eliminarla.",
            ]);
        }

        DB::transaction(function () use ($workspace) {
            $workspace->delete();
        });
    }
}
