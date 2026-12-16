<?php

namespace App\Http\Resources;

use App\Enums\ControlType;
use App\Models\Hazard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Hazard
 */
class HazardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'risk_matrix_id' => $this->risk_matrix_id,
            'workspace_id' => $this->workspace_id,
            'workspace_name' => $this->workspace?->name,
            'position_id' => $this->position_id,
            'position_name' => $this->position?->name,
            'process' => $this->process,
            'hazard_type' => $this->hazard_type->value,
            'hazard_type_label' => $this->hazard_type->label(),
            'risk_factor' => $this->risk_factor,
            'description' => $this->description,
            'exposed_workers' => $this->exposed_workers,
            'probability' => $this->probability->value,
            'consequence' => $this->consequence->value,
            'risk_level' => $this->risk_level->value,
            'risk_level_label' => $this->risk_level->label(),
            'controls' => array_map(fn (array $control) => [
                'type' => $control['type'],
                'type_label' => ControlType::tryFrom($control['type'])?->label() ?? $control['type'],
                'description' => $control['description'],
            ], $this->controls ?? []),
            'responsible' => $this->responsible,
            'target_date' => $this->target_date?->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
        ];
    }
}
