<?php

namespace App\Http\Resources;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Document
 */
class DocumentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * The storage path (filepath) is intentionally not exposed to the client.
     *
     * @return array{
     *     id: int,
     *     documentable_type: string,
     *     documentable_id: int,
     *     key: string,
     *     filename: string,
     *     sha256: string,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'documentable_type' => $this->documentable_type,
            'documentable_id' => $this->documentable_id,
            'key' => $this->key,
            'filename' => $this->filename,
            'sha256' => $this->sha256,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
