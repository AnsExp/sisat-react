<?php

namespace App\Http\Requests\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rules of a "report" board: "store" adds the report of a period, "section"
 * marks or unmarks a section, "issue" issues the report and "delete"
 * removes it. An issued report no longer changes. Each activity extends it
 * in App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class ReportBoardRules implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $step = $request->input('step');
        $rules = ['step' => ['required', 'string', Rule::in(['store', 'section', 'issue', 'delete']), 'bail']];

        if ($step === 'store') {
            $rules['period'] = ['required', 'string', 'max:80', $this->notListedYet($company, $activity)];
        }

        if (in_array($step, ['section', 'issue', 'delete'], true)) {
            $rules['result.id'] = [
                'required',
                'integer',
                Rule::exists('sisat_results', 'id')
                    ->where('company_id', $company->id)
                    ->where('sisat_activity_id', $activity->id),
            ];
        }

        if ($step === 'section') {
            $rules['section'] = ['required', Rule::in(array_keys(Board::config($activity, 'report')['sections']))];
            $rules['checked'] = ['required', 'boolean'];
        }

        if ($step === 'issue') {
            $rules['date'] = ['required', 'date', 'before_or_equal:today'];
            $rules['to'] = ['required', 'string', 'max:160'];
            $rules['document'] = ['nullable', 'file', 'mimetypes:application/pdf', 'max:4096'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period.required' => 'El período es obligatorio.',
            'period.max' => 'El período no debe exceder los :max caracteres.',
            'result.id.*' => 'El informe no existe.',
            'section.*' => 'La sección seleccionada no es válida.',
            'checked.*' => 'Indica si la sección se marca o se desmarca.',
            'date.required' => 'La fecha de emisión es obligatoria.',
            'date.date' => 'La fecha de emisión no es válida.',
            'date.before_or_equal' => 'La fecha de emisión no puede ser posterior a hoy.',
            'to.required' => 'Indica a quién se entregó el informe.',
            'to.max' => 'El destinatario no debe exceder los :max caracteres.',
            'document.file' => 'La constancia debe ser un archivo.',
            'document.mimetypes' => 'La constancia debe ser un PDF.',
            'document.max' => 'La constancia no debe pesar más de 4 MB.',
        ];
    }

    /**
     * There is a single report per period (case insensitive).
     */
    private function notListedYet(Company $company, SisatActivity $activity): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($company, $activity) {
            $period = mb_strtolower(trim((string) $value));
            $isListed = Board::records($activity, $company)
                ->contains(fn (SisatResult $record) => mb_strtolower($record->data['period']['label'] ?? '') === $period);

            if ($isListed) {
                $fail('Este período ya está en la lista.');
            }
        };
    }
}
