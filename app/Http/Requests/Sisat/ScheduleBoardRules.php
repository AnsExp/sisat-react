<?php

namespace App\Http\Requests\Sisat;

use App\Enums\VerificationFrequency;
use App\Enums\VerificationOutcome;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rules of a "schedule" board: "store" adds an item, "verify" registers its
 * verification of a month, "unverify" removes that verification and
 * "delete" removes the item. Each activity extends it in
 * App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class ScheduleBoardRules implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $step = $request->input('step');
        $rules = ['step' => ['required', 'string', Rule::in(['store', 'verify', 'unverify', 'delete']), 'bail']];

        if ($step === 'store') {
            $rules['name'] = ['required', 'string', 'max:120', $this->notListedYet($company, $activity)];
            $rules['frequency'] = ['required', 'integer', Rule::enum(VerificationFrequency::class)];
            $rules['start'] = ['required', 'date_format:Y-m'];
        }

        if (in_array($step, ['verify', 'unverify', 'delete'], true)) {
            $rules['result.id'] = [
                'required',
                'integer',
                Rule::exists('sisat_results', 'id')
                    ->where('company_id', $company->id)
                    ->where('sisat_activity_id', $activity->id),
            ];
        }

        if (in_array($step, ['verify', 'unverify'], true)) {
            $rules['month'] = ['required', 'date_format:Y-m'];
        }

        if ($step === 'verify') {
            $rules['date'] = ['required', 'date', 'before_or_equal:today'];
            $rules['outcome'] = ['required', Rule::enum(VerificationOutcome::class)];
            $rules['findings'] = ['nullable', 'required_if:outcome,'.VerificationOutcome::NONCONFORMING->value, 'string', 'max:2000'];
            $rules['document'] = ['nullable', 'file', 'mimetypes:application/pdf', 'max:2048'];

            if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->string('month'))) {
                $rules['date'][] = "after_or_equal:{$request->string('month')}-01";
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
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no debe exceder los :max caracteres.',
            'frequency.*' => 'Selecciona la frecuencia de verificación.',
            'start.*' => 'Indica el mes de la primera verificación.',
            'result.id.*' => 'El ítem no existe.',
            'month.*' => 'El mes no es válido.',
            'date.required' => 'La fecha de ejecución es obligatoria.',
            'date.date' => 'La fecha de ejecución no es válida.',
            'date.before_or_equal' => 'La fecha de ejecución no puede ser posterior a hoy.',
            'date.after_or_equal' => 'La fecha no puede ser anterior al mes programado.',
            'outcome.*' => 'Selecciona el resultado.',
            'findings.required_if' => 'Describe las no conformidades detectadas.',
            'findings.max' => 'Las no conformidades no deben exceder los :max caracteres.',
            'document.file' => 'La evidencia debe ser un archivo.',
            'document.mimetypes' => 'La evidencia debe ser un PDF.',
            'document.max' => 'La evidencia no debe pesar más de 2 MB.',
        ];
    }

    /**
     * The same item can not be listed twice (case insensitive).
     */
    private function notListedYet(Company $company, SisatActivity $activity): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($company, $activity) {
            $name = mb_strtolower(trim((string) $value));
            $isListed = Board::records($activity, $company)
                ->contains(fn (SisatResult $record) => mb_strtolower($record->data['system']['name'] ?? '') === $name);

            if ($isListed) {
                $fail('Este ítem ya está en el cronograma.');
            }
        };
    }
}
