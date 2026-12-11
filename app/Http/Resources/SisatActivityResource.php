<?php

namespace App\Http\Resources;

use App\Models\SisatActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SisatActivity
 */
class SisatActivityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     responsable: string|null,
     *     responsable_label: string|null,
     *     support: string|null,
     *     support_label: string|null,
     *     rules: array<string, mixed>|null,
     *     sisat_module_id: int,
     *     module: mixed,
     *     results: mixed,
     *     documents: mixed,
     *     results_count: mixed,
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
            'responsable' => $this->responsable?->value,
            'responsable_label' => $this->responsable?->label(),
            'support' => $this->support?->value,
            'support_label' => $this->support?->label(),
            'rules' => $this->rules,
            'sisat_module_id' => $this->sisat_module_id,
            'module' => $this->whenLoaded('module', fn ($module) => SisatModuleResource::make($module)->resolve()),
            'results' => $this->whenLoaded('results', fn ($results) => SisatResultResource::collection($results)->resolve()),
            'documents' => $this->whenLoaded('documents', fn ($documents) => DocumentResource::collection($documents)->resolve()),
            'results_count' => $this->whenCounted('results'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
