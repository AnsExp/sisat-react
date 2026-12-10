<?php

namespace App\Http\Resources;

use App\Models\SisatResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A process of the "process mapping" SISAT activity, stored in the data of a
 * SisatResult. Only the filename of its map is exposed, not its storage path.
 *
 * @mixin SisatResult
 */
class MappedProcessResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     process_map: array{filename: string}|null,
     * }
     */
    public function toArray(Request $request): array
    {
        $processMap = $this->data['process_map'] ?? null;

        return [
            'id' => $this->id,
            'name' => $this->data['name'],
            'process_map' => $processMap === null ? null : [
                'filename' => $processMap['filename'],
                'sha256' => $processMap['sha256'],
            ],
        ];
    }
}
