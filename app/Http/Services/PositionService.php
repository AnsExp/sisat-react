<?php

namespace App\Http\Services;

use App\Http\Requests\PositionRequest;
use App\Models\Position;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @mixin Position
 */
class PositionService
{
    public function store(PositionRequest $request, Workspace $workspace): Position
    {
        return DB::transaction(function () use ($request, $workspace) {
            return $workspace->positions()->create([
                'name' => $request->input('name'),
            ]);
        });
    }

    public function update(PositionRequest $request, Position $position): Position
    {
        return DB::transaction(function () use ($request, $position) {
            $position->update([
                'name' => $request->input('name'),
            ]);

            return $position;
        });
    }

    /**
     * Deletes the position. A position with employees can not be deleted.
     *
     * @throws ValidationException
     */
    public function destroy(Position $position): void
    {
        if ($position->employees()->exists()) {
            throw ValidationException::withMessages([
                'position' => "El cargo {$position->name} tiene empleados asignados. Reubícalos antes de eliminarlo.",
            ]);
        }

        DB::transaction(function () use ($position) {
            $position->delete();
        });
    }
}
