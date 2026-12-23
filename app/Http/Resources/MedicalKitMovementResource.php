<?php

namespace App\Http\Resources;

use App\Models\MedicalKitMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MedicalKitMovement
 */
class MedicalKitMovementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{id: int, type: string, type_label: string, quantity: int, balance: int, notes: string|null, user: string|null, created_at: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'quantity' => $this->quantity,
            'balance' => $this->balance,
            'notes' => $this->notes,
            'user' => $this->user?->name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
