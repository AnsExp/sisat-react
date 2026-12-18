<?php

namespace App\Http\Resources;

use App\Models\Cie;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cie
 */
class CieResource extends JsonResource
{
    /**
     * @return array{code: string, description: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'description' => $this->description,
        ];
    }
}
