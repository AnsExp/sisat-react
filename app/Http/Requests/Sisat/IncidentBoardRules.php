<?php

namespace App\Http\Requests\Sisat;

use App\Enums\Concerns\CaseFlow;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rules of a board of incidents: "store" registers a case and "advance"
 * moves it to its next stage. Each activity extends it in
 * App\Http\Requests\Sisat\{Module}\{Activity}.
 */
abstract class IncidentBoardRules implements SisatRules
{
    /**
     * @return class-string<CaseFlow>
     */
    abstract protected function stages(): string;

    /**
     * @return class-string<BackedEnum>
     */
    abstract protected function types(): string;

    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = ['step' => ['required', 'string', Rule::in(['store', 'advance']), 'bail']];

        if ($request->input('step') === 'store') {
            $rules['work_incident'] = ['required', Rule::enum($this->types())];
            $rules['employee.id'] = ['required', 'integer', Rule::exists('employees', 'id')->where('company_id', $company->id)];
            $rules['date'] = ['required', 'date', 'before_or_equal:today'];
            $rules['description'] = ['nullable', 'string', 'max:5000'];
        }

        if ($request->input('step') === 'advance') {
            $incident = $activity->results()
                ->where('company_id', $company->id)
                ->find($request->integer('result.id'));

            $rules['result.id'] = [
                'required',
                'integer',
                Rule::exists('sisat_results', 'id')
                    ->where('company_id', $company->id)
                    ->where('sisat_activity_id', $activity->id),
                'bail',
            ];
            $rules['from'] = ['required', 'string', Rule::in($this->advanceableStatus($incident))];
            $rules['date'] = ['required', 'date', 'before_or_equal:today'];
            $rules['details'] = ['required', 'string', 'min:3', 'max:5000'];
            $rules['document'] = ['nullable', 'file', 'mimetypes:application/pdf', 'max:2048'];

            if (isset($incident?->data['date'])) {
                $rules['date'][] = 'after_or_equal:'.$incident->data['date'];
            }
        }

        return $rules;
    }

    /**
     * The stage the case must be in to advance: the one it is in now, unless
     * it is the last one. Another user may have moved it after the board was
     * loaded, and then "from" no longer matches.
     *
     * @return list<string>
     */
    private function advanceableStatus(?SisatResult $incident): array
    {
        $status = $this->stages()::tryFrom($incident?->data['status'] ?? '');

        return $status && ! $status->isLast() ? [$status->value] : [];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'work_incident.required' => 'Selecciona el tipo de incidente.',
            'work_incident.enum' => 'El tipo de incidente seleccionado no es válido.',
            'employee.id.required' => 'Selecciona el trabajador.',
            'employee.id.exists' => 'El trabajador no pertenece a la empresa.',
            'date.required' => 'La fecha es obligatoria.',
            'date.date' => 'La fecha no es válida.',
            'date.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'date.after_or_equal' => 'La fecha no puede ser anterior a la fecha del suceso.',
            'description.max' => 'La descripción no debe exceder los :max caracteres.',
            'result.id.required' => 'El caso no existe.',
            'result.id.exists' => 'El caso no existe.',
            'from.required' => 'El caso cambió de etapa mientras se editaba. Revisa el tablero.',
            'from.in' => 'El caso cambió de etapa mientras se editaba o ya está en su última etapa. Revisa el tablero.',
            'details.required' => 'El detalle es obligatorio.',
            'details.min' => 'El detalle debe tener al menos :min caracteres.',
            'details.max' => 'El detalle no debe exceder los :max caracteres.',
            'document.file' => 'La evidencia debe ser un archivo.',
            'document.mimetypes' => 'La evidencia debe ser un PDF.',
            'document.max' => 'La evidencia no debe pesar más de 2 MB.',
        ];
    }
}
