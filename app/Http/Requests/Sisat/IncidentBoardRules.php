<?php

namespace App\Http\Requests\Sisat;

use App\Enums\Concerns\CaseFlow;
use App\Models\SisatActivity;
use BackedEnum;
use Illuminate\Validation\Rule;

/**
 * Rules of a board of incidents: a board of cases whose stages and types
 * are enums instead of configuration. Each activity extends it in
 * App\Http\Requests\Sisat\{Module}\{Activity}.
 */
abstract class IncidentBoardRules extends CaseBoardRules
{
    /**
     * @return class-string<CaseFlow>
     */
    abstract protected function stages(): string;

    /**
     * @return class-string<BackedEnum>
     */
    abstract protected function types(): string;

    protected function stageValues(SisatActivity $activity): array
    {
        return array_column($this->stages()::cases(), 'value');
    }

    protected function typeRules(SisatActivity $activity): array
    {
        return ['work_incident' => ['required', Rule::enum($this->types())]];
    }

    protected function hasEmployee(SisatActivity $activity): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'work_incident.required' => 'Selecciona el tipo de incidente.',
            'work_incident.enum' => 'El tipo de incidente seleccionado no es válido.',
            'date.after_or_equal' => 'La fecha no puede ser anterior a la fecha del suceso.',
        ];
    }
}
