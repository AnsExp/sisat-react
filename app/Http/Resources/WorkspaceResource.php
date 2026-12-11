<?php

namespace App\Http\Resources;

use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Workspace
 */
class WorkspaceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     company_id: int,
     *     company: mixed,
     *     positions: mixed,
     *     employees: mixed,
     *     positions_count: mixed,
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
            'company_id' => $this->company_id,
            'company' => $this->whenLoaded('company', fn ($company) => CompanyResource::make($company)->resolve()),
            'positions' => $this->whenLoaded('positions', fn ($positions) => PositionResource::collection($positions)->resolve()),
            'employees' => $this->whenLoaded('employees', fn ($employees) => EmployeeResource::collection($employees)->resolve()),
            'positions_count' => $this->whenCounted('positions'),
            'employees_count' => $this->whenCounted('employees'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
