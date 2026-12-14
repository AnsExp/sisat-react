<?php

namespace App\Http\Requests\Sisat\GuidancePlanning;

use App\Enums\ManagementPlanningStatus;
use App\Enums\ManagementPlanningType;
use App\Http\Requests\Sisat\IncidentBoardRules;
use App\Models\SisatActivity;
use Illuminate\Validation\Rule;

class ManagementPlanning extends IncidentBoardRules
{
    protected function stages(): string
    {
        return ManagementPlanningStatus::class;
    }

    protected function types(): string
    {
        return ManagementPlanningType::class;
    }

    protected function typeRules(SisatActivity $activity): array
    {
        return ['type' => ['required', Rule::enum($this->types())]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'type.*' => 'Selecciona el tipo de cambio.',
            'employee.id.required' => 'Selecciona el solicitante.',
            'employee.id.exists' => 'El solicitante no pertenece a la empresa.',
            'date.after_or_equal' => 'La fecha no puede ser anterior a la fecha del cambio.',
        ];
    }
}
