<?php

namespace App\Http\Sisat;

use App\Enums\Concerns\CaseFlow;
use App\Http\Resources\WorkIncidentResource;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use BackedEnum;

/**
 * Props of a board of incidents: a board of cases whose stages and types
 * are enums instead of configuration. Each activity extends it in
 * App\Http\Sisat\{Module}\{Activity}.
 */
abstract class IncidentBoardData extends CaseBoardData
{
    /**
     * @return class-string<CaseFlow>
     */
    abstract protected function stages(): string;

    /**
     * Enum with the types of case, which has a label().
     *
     * @return class-string<BackedEnum>
     */
    abstract protected function types(): string;

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            'work_incident_types' => $this->typeOptions($activity),
            ...$this->boardProps($company, $activity),
        ];
    }

    protected function stageOptions(SisatActivity $activity): array
    {
        return array_map(fn (CaseFlow $stage) => [
            'value' => $stage->value,
            'label' => $stage->label(),
            'plural_label' => $stage->pluralLabel(),
            'detail_hint' => $stage->detailHint(),
        ], $this->stages()::cases());
    }

    protected function typeOptions(SisatActivity $activity): array
    {
        return array_map(fn (BackedEnum $type) => [
            'value' => $type->value,
            'label' => $type->label(),
        ], $this->types()::cases());
    }

    protected function hasEmployee(SisatActivity $activity): bool
    {
        return true;
    }

    protected function resource(): string
    {
        return WorkIncidentResource::class;
    }
}
