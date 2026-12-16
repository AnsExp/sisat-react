<?php

namespace App\Http\Resources;

use App\Models\RiskMatrix;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RiskMatrix
 */
class RiskMatrixResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'version' => $this->version,
            'evaluated_on' => $this->evaluated_on->toDateString(),
            'review_on' => $this->review_on?->toDateString(),
            'notes' => $this->notes,
            'hazards_count' => $this->whenCounted('hazards'),
            'hazards' => $this->whenLoaded('hazards', fn ($hazards) => HazardResource::collection($hazards)->resolve()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
