<?php

namespace App\Http\Resources;

use App\Models\DispensaryCare;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DispensaryCare
 */
class DispensaryCareResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'reason' => $this->reason,
            'evaluation_physical' => $this->evaluation_physical,
            'instructions' => $this->instructions,
            'medications' => $this->medications ?? [],
            'disposition' => $this->disposition->value,
            'disposition_label' => $this->disposition->label(),
            'next_date' => $this->next_date?->toDateString(),
            'employee' => $this->whenLoaded('employee', fn ($employee) => EmployeeResource::make($employee)->resolve()),
            'diagnosis' => $this->whenLoaded('cie', fn ($cie) => CieResource::make($cie)->resolve()),
            'vital_signs' => $this->whenLoaded('vitalSigns', fn ($vitalSigns) => $vitalSigns->data),
        ];
    }
}
