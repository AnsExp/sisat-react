<?php

namespace App\Http\Resources;

use App\Models\SisatModule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SisatModule
 */
class SisatModuleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     activities: mixed,
     *     activities_count: mixed,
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
            'activities' => $this->whenLoaded('activities', fn ($activities) => SisatActivityResource::collection($activities)->resolve()),
            'activities_count' => $this->whenCounted('activities'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
