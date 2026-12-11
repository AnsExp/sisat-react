<?php

namespace App\Http\Requests\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Support\Boards\Board;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rules of a "workers" board: the record of an employee, with the fields
 * and states of its configuration. Each activity extends it in
 * App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class WorkersBoardRules implements SisatRules
{
    /** @var array<string, mixed> */
    private array $config = [];

    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $this->config = Board::config($activity, 'workers');

        $rules = [
            'employee.id' => ['required', 'integer', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'state' => ['required', Rule::in(array_keys($this->config['states']))],
            'fields' => ['nullable', 'array:'.implode(',', array_keys($this->config['fields']))],
            'notes' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:2048'],
        ];

        foreach ($this->config['fields'] as $key => $field) {
            $rules["fields.{$key}"] = ($field['type'] ?? null) === 'date'
                ? ['nullable', 'date']
                : ['nullable', Rule::in($field['options'])];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'employee.id.required' => 'Selecciona el trabajador.',
            'employee.id.exists' => 'El trabajador no pertenece a la empresa.',
            'date.required' => 'La fecha es obligatoria.',
            'date.date' => 'La fecha no es válida.',
            'date.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'state.required' => 'Selecciona el resultado.',
            'state.in' => 'El resultado seleccionado no es válido.',
            'notes.max' => 'Las observaciones no deben exceder los :max caracteres.',
            'document.file' => 'La evidencia debe ser un archivo.',
            'document.mimetypes' => 'La evidencia debe ser un PDF.',
            'document.max' => 'La evidencia no debe pesar más de 2 MB.',
        ];

        foreach ($this->config['fields'] ?? [] as $key => $field) {
            $messages["fields.{$key}.date"] = "El campo {$field['label']} no es una fecha válida.";
            $messages["fields.{$key}.in"] = "El valor de {$field['label']} no es válido.";
        }

        return $messages;
    }
}
