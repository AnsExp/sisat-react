<?php

namespace App\Http\Requests\Sisat;

use App\Enums\TrainingModality;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Support\Boards\Board;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rules of a "program" board: "store" programs an activity in a month of
 * the year, "execute" registers its execution and "delete" removes it. When
 * the board is of trainings (config "training"), the execution also has its
 * modality and how many workers were evaluated and approved.
 * Each activity extends it in App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class ProgramBoardRules implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = ['step' => ['required', 'string', Rule::in(['store', 'execute', 'delete']), 'bail']];

        if ($request->input('step') === 'store') {
            $rules['name'] = ['required', 'string', 'max:160'];
            $rules['year'] = ['required', 'integer', 'between:2000,2100'];
            $rules['month'] = ['required', 'integer', 'between:1,12'];
            $rules['invited'] = ['required', 'integer', 'min:1'];
        }

        if (in_array($request->input('step'), ['execute', 'delete'], true)) {
            $rules['result.id'] = [
                'required',
                'integer',
                Rule::exists('sisat_results', 'id')
                    ->where('company_id', $company->id)
                    ->where('sisat_activity_id', $activity->id),
                'bail',
            ];
        }

        if ($request->input('step') === 'execute') {
            $rules['result.id'][] = $this->notExecutedYet($activity);
            $rules['date'] = ['required', 'date', 'before_or_equal:today'];
            $rules['participants'] = ['required', 'integer', 'min:0'];
            $rules['document'] = ['nullable', 'file', 'mimetypes:application/pdf', 'max:2048'];

            if (Board::config($activity, 'program')['training'] ?? false) {
                $rules['modality'] = ['required', Rule::enum(TrainingModality::class)];
                $rules['evaluated'] = ['required', 'integer', 'min:0', 'lte:participants'];
                $rules['approved'] = ['required', 'integer', 'min:0', 'lte:evaluated'];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'La actividad es obligatoria.',
            'name.max' => 'La actividad no debe exceder los :max caracteres.',
            'year.*' => 'El año no es válido.',
            'month.required' => 'Selecciona el mes.',
            'month.*' => 'El mes no es válido.',
            'invited.required' => 'Indica cuántos trabajadores se convocan.',
            'invited.*' => 'Los convocados deben ser al menos 1.',
            'result.id.required' => 'La actividad no existe.',
            'result.id.exists' => 'La actividad no existe.',
            'date.required' => 'La fecha de ejecución es obligatoria.',
            'date.date' => 'La fecha de ejecución no es válida.',
            'date.before_or_equal' => 'La fecha de ejecución no puede ser posterior a hoy.',
            'participants.required' => 'Indica cuántos trabajadores participaron.',
            'participants.*' => 'Los participantes deben ser 0 o más.',
            'modality.*' => 'Selecciona si la capacitación fue interna o externa.',
            'evaluated.required' => 'Indica cuántos trabajadores se evaluaron.',
            'evaluated.lte' => 'Los evaluados no pueden ser más que los participantes.',
            'evaluated.*' => 'Los evaluados deben ser 0 o más.',
            'approved.required' => 'Indica cuántos trabajadores aprobaron.',
            'approved.lte' => 'Los aprobados no pueden ser más que los evaluados.',
            'approved.*' => 'Los aprobados deben ser 0 o más.',
            'document.file' => 'La evidencia debe ser un archivo.',
            'document.mimetypes' => 'La evidencia debe ser un PDF.',
            'document.max' => 'La evidencia no debe pesar más de 2 MB.',
        ];
    }

    private function notExecutedYet(SisatActivity $activity): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($activity) {
            if (! empty($activity->results()->find($value)?->data['execution'])) {
                $fail('La actividad ya tiene su ejecución registrada.');
            }
        };
    }
}
