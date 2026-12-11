<?php

namespace App\Http\Resources;

use App\Models\SisatResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SisatResult
 */
class SisatResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     company_id: int,
     *     sisat_activity_id: int,
     *     results: array<string, mixed>|null,
     *     company: mixed,
     *     activity: mixed,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'sisat_activity_id' => $this->sisat_activity_id,
            'results' => $this->results,
            'company' => $this->whenLoaded('company', fn ($company) => CompanyResource::make($company)->resolve()),
            'activity' => $this->whenLoaded('activity', fn ($activity) => SisatActivityResource::make($activity)->resolve()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
