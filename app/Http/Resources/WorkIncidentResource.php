<?php

namespace App\Http\Resources;

use App\Enums\Concerns\CaseFlow;
use App\Enums\WorkIncidentStatus;
use App\Enums\WorkIncidentType;
use BackedEnum;

/**
 * A case of a board of incidents: a case whose stages and types are enums
 * instead of configuration.
 */
class WorkIncidentResource extends CaseResource
{
    /**
     * Stages of the board; the ones of "data review" by default.
     *
     * @return class-string<CaseFlow>
     */
    protected function stages(): string
    {
        return WorkIncidentStatus::class;
    }

    /**
     * Types of case of the board.
     *
     * @return class-string<BackedEnum>
     */
    protected function types(): string
    {
        return WorkIncidentType::class;
    }

    protected function stageValues(): array
    {
        return array_column($this->stages()::cases(), 'value');
    }

    protected function typeFields(): array
    {
        $type = $this->types()::tryFrom($this->data['work_incident'] ?? '');

        return [
            'work_incident' => $type?->value,
            'work_incident_label' => $type?->label() ?? 'Sin tipo',
        ];
    }
}
