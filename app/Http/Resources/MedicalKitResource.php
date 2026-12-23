<?php

namespace App\Http\Resources;

use App\Models\MedicalKit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MedicalKit
 */
class MedicalKitResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{id: int, medication: string, presentation: string, unit: string, min_stock: int, stock: int, is_low_stock: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medication' => $this->medication,
            'presentation' => $this->presentation,
            'unit' => $this->unit,
            'min_stock' => $this->min_stock,
            'stock' => $this->stock,
            'is_low_stock' => $this->isLowStock(),
        ];
    }
}
