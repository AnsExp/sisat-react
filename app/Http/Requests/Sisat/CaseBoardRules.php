<?php

namespace App\Http\Requests\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rules of a "cases" board: "store" registers a case and "advance" moves it
 * to its next stage. Each activity extends it in
 * App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class CaseBoardRules implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = ['step' => ['required', 'string', Rule::in($this->steps()), 'bail']];

        return match ($request->input('step')) {
            'store' => $rules + $this->storeRules($company, $activity),
            'advance' => $rules + $this->advanceRules($request, $company, $activity),
            default => $rules + $this->otherStepRules($request, $company, $activity),
        };
    }

    /**
     * Steps the board accepts.
     *
     * @return list<string>
     */
    protected function steps(): array
    {
        return ['store', 'advance'];
    }

    /**
     * Rules of the steps a board adds to "store" and "advance".
     *
     * @return array<string, list<mixed>>
     */
    protected function otherStepRules(Request $request, Company $company, SisatActivity $activity): array
    {
        return [];
    }

    /**
     * Whether the case can still move to its next stage.
     */
    protected function canAdvance(SisatResult $case): bool
    {
        return true;
    }

    /**
     * Stages of the board, in the order of the flow.
     *
     * @return list<string>
     */
    protected function stageValues(SisatActivity $activity): array
    {
        return array_keys(Board::config($activity, 'cases')['stages']);
    }

    /**
     * Rules of the type of case, by the name of its field.
     *
     * @return array<string, list<mixed>>
     */
    protected function typeRules(SisatActivity $activity): array
    {
        return ['type' => ['required', 'string', Rule::in(array_keys(Board::config($activity, 'cases')['types']))]];
    }

    /**
     * Whether each case belongs to an employee.
     */
    protected function hasEmployee(SisatActivity $activity): bool
    {
        return Board::config($activity, 'cases')['employee'];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function storeRules(Company $company, SisatActivity $activity): array
    {
        $rules = [
            ...$this->typeRules($activity),
            'date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];

        if ($this->hasEmployee($activity)) {
            $rules['employee.id'] = ['required', 'integer', Rule::exists('employees', 'id')->where('company_id', $company->id)];
        }

        return $rules;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function advanceRules(Request $request, Company $company, SisatActivity $activity): array
    {
        $case = Board::find($activity, $company, $request->integer('result.id'));

        $rules = [
            'result.id' => [
                'required',
                'integer',
                Rule::exists('sisat_results', 'id')
                    ->where('company_id', $company->id)
                    ->where('sisat_activity_id', $activity->id),
                'bail',
            ],
            'from' => ['required', 'string', Rule::in($this->advanceableStatus($case, $activity))],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'details' => ['required', 'string', 'min:3', 'max:5000'],
            'document' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:2048'],
        ];

        if (isset($case?->data['date'])) {
            $rules['date'][] = 'after_or_equal:'.$case->data['date'];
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
    private function advanceableStatus(?SisatResult $case, SisatActivity $activity): array
    {
        $status = $case?->data['status'] ?? null;
        $advanceable = array_slice($this->stageValues($activity), 0, -1);

        return in_array($status, $advanceable, true) && $this->canAdvance($case) ? [$status] : [];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.*' => 'Selecciona el tipo.',
            'employee.id.required' => 'Selecciona el trabajador.',
            'employee.id.exists' => 'El trabajador no pertenece a la empresa.',
            'date.required' => 'La fecha es obligatoria.',
            'date.date' => 'La fecha no es válida.',
            'date.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'date.after_or_equal' => 'La fecha no puede ser anterior a la fecha del caso.',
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
