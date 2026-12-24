<?php

namespace App\Http\Resources;

use App\Enums\EmployeeDocumentType;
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
     *     key: string,
     *     type_label: string|null,
     *     filename: string,
     *     date: string|null,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'type_label' => EmployeeDocumentType::tryFrom((string) $this->key)?->label(),
            'filename' => $this->filename,
            'date' => $this->created_at ? $this->date()->toDateString() : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
