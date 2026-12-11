<?php

namespace App\Http\Resources;

use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Position
 */
class PositionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     workspace_id: int,
     *     workspace: mixed,
     *     employees: mixed,
     *     employees_count: mixed,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'workspace_id' => $this->workspace_id,
            'workspace' => $this->whenLoaded('workspace', fn ($workspace) => WorkspaceResource::make($workspace)->resolve()),
            'employees' => $this->whenLoaded('employees', fn ($employees) => EmployeeResource::collection($employees)->resolve()),
            'employees_count' => $this->whenCounted('employees'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
