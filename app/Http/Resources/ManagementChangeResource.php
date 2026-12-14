<?php

namespace App\Http\Resources;

use App\Enums\ManagementPlanningStatus;
use App\Enums\ManagementPlanningType;

/**
 * A change of the "management planning" board.
 */
class ManagementChangeResource extends WorkIncidentResource
{
    protected function stages(): string
    {
        return ManagementPlanningStatus::class;
    }

    protected function types(): string
    {
        return ManagementPlanningType::class;
    }

    protected function typeFields(): array
    {
        $type = ManagementPlanningType::tryFrom($this->data['type'] ?? '');

        return [
            'type' => $type?->value,
            'type_label' => $type?->label() ?? 'Sin tipo',
        ];
    }
}
