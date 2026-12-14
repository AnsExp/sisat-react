<?php

namespace App\Http\Sisat\GuidancePlanning;

use App\Enums\ManagementPlanningStatus;
use App\Enums\ManagementPlanningType;
use App\Http\Resources\ManagementChangeResource;
use App\Http\Sisat\IncidentBoardData;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;

/**
 * Board of the changes of the company (new machines, methods, services...):
 * requested → evaluated → measures defined → authorized.
 */
class ManagementPlanning extends IncidentBoardData
{
    protected function stages(): string
    {
        return ManagementPlanningStatus::class;
    }

    protected function types(): string
    {
        return ManagementPlanningType::class;
    }

    protected function resource(): string
    {
        return ManagementChangeResource::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            'board' => [
                'item' => 'Cambio',
                'employee' => $this->hasEmployee($activity),
                'employee_label' => 'Solicitante',
                'types' => $this->typeOptions($activity),
            ],
            ...$this->boardProps($company, $activity),
        ];
    }
}
