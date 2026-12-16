<?php

namespace App\Http\Resources;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Company
 */
class CompanyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     ruc: string,
     *     address: string,
     *     email: string,
     *     ciiu_id: int,
     *     ciiu: mixed,
     *     ceo: mixed,
     *     workspaces: mixed,
     *     employees: mixed,
     *     sisat_results: mixed,
     *     workspaces_count: mixed,
     *     employees_count: mixed,
     *     sisat_results_count: mixed,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'ruc' => $this->ruc,
            'address' => $this->address,
            'email' => $this->email,
            'ciiu_id' => $this->ciiu_id,
            'ciiu' => $this->whenLoaded('ciiu', fn ($ciiu) => CiiuResource::make($ciiu)->resolve()),
            'ceo' => $this->whenLoaded('metadata', fn () => $this->ceo),
            'workspaces' => $this->whenLoaded('workspaces', fn ($w) => WorkspaceResource::collection($w)->resolve()),
            'employees' => $this->whenLoaded('employees', fn ($e) => EmployeeResource::collection($e)->resolve()),
            'sisat_results' => $this->whenLoaded('sisatResults', fn ($s) => SisatResultResource::collection($s)->resolve()),
            'workspaces_count' => $this->whenCounted('workspaces'),
            'employees_count' => $this->whenCounted('employees'),
            'sisat_results_count' => $this->whenCounted('sisatResults'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
