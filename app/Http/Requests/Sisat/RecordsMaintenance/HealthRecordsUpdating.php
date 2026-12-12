<?php

namespace App\Http\Requests\Sisat\RecordsMaintenance;

use App\Http\Requests\Sisat\WorkersBoardRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Closure;
use Illuminate\Http\Request;

class HealthRecordsUpdating extends WorkersBoardRules
{
    private const MISSING = 'Faltan';

    /**
     * The evaluations and the exams are required, and a health record can
     * not be complete while some of them are missing.
     */
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = parent::rules($request, $company, $module, $activity);

        foreach (['evaluaciones', 'examenes'] as $field) {
            $rules["fields.{$field}"] = ['required', ...array_diff($rules["fields.{$field}"], ['nullable'])];
        }

        $rules['state'][] = function (string $attribute, mixed $value, Closure $fail) use ($request) {
            if ($value === 'completo' && in_array(self::MISSING, (array) $request->input('fields'), true)) {
                $fail('El expediente no puede estar completo si faltan evaluaciones o exámenes.');
            }
        };

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'fields.evaluaciones.required' => 'Indica el estado de las evaluaciones.',
            'fields.examenes.required' => 'Indica el estado de los exámenes.',
        ];
    }
}
