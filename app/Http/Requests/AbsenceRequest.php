<?php

namespace App\Http\Requests;

use App\Enums\AbsenceCause;
use App\Models\Absence;
use App\Models\Document;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An absence of the employee of the route, new or the one of the route. It
 * cannot share a day with another absence of the same employee.
 */
class AbsenceRequest extends FormRequest
{
    /**
     * Most documents attached to one absence.
     */
    public const MAX_DOCUMENTS = 5;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'cause' => ['required', Rule::enum(AbsenceCause::class)],
            'diagnosis_code' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z]\d{2}(\.[0-9A-Za-z]{1,4})?$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'documents' => ['nullable', 'array', 'max:'.(self::MAX_DOCUMENTS - $this->attachedDocuments())],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * The diagnosis code is kept in capitals, as CIE-10 writes it.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('diagnosis_code'))) {
            $this->merge(['diagnosis_code' => strtoupper(trim($this->input('diagnosis_code'))) ?: null]);
        }
    }

    /**
     * Checks that need the database: the absence does not overlap another
     * one of the employee, and no document was already uploaded (the hash of
     * every document is unique).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['starts_on', 'ends_on'])) {
                    return;
                }

                /** @var Employee $employee */
                $employee = $this->route('employee');
                $overlapping = $employee->absence()
                    ->when($this->route('absence'), fn ($query, Absence $absence) => $query->whereKeyNot($absence->id))
                    ->overlapping($this->input('starts_on'), $this->input('ends_on'))
                    ->orderBy('starts_on')
                    ->first();

                if ($overlapping) {
                    $validator->errors()->add('starts_on', sprintf(
                        'El empleado ya tiene una ausencia del %s al %s que coincide con estas fechas.',
                        $overlapping->starts_on->format('d/m/Y'),
                        $overlapping->ends_on->format('d/m/Y'),
                    ));
                }
            },
            function (Validator $validator): void {
                $hashes = [];

                foreach ((array) $this->file('documents', []) as $index => $document) {
                    if (! $document instanceof UploadedFile || $validator->errors()->has("documents.{$index}")) {
                        continue;
                    }

                    $hash = sha256($document->getContent());

                    if (in_array($hash, $hashes, true)) {
                        $validator->errors()->add("documents.{$index}", "El archivo {$document->getClientOriginalName()} está adjunto dos veces.");
                    } elseif (Document::where('sha256', $hash)->exists()) {
                        $validator->errors()->add("documents.{$index}", "El archivo {$document->getClientOriginalName()} ya está registrado en el sistema.");
                    }

                    $hashes[] = $hash;
                }
            },
        ];
    }

    /**
     * Documents the absence of the route already has (none for a new one).
     */
    private function attachedDocuments(): int
    {
        return $this->route('absence')?->documents()->count() ?? 0;
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starts_on.required' => 'Ingresa la fecha de inicio.',
            'starts_on.date_format' => 'La fecha de inicio no es válida.',
            'ends_on.required' => 'Ingresa la fecha de fin.',
            'ends_on.date_format' => 'La fecha de fin no es válida.',
            'ends_on.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
            'cause.required' => 'Selecciona la causa de la ausencia.',
            'cause.enum' => 'La causa seleccionada no es válida.',
            'diagnosis_code.max' => 'El código CIE-10 no es válido, p. ej. J06.9.',
            'diagnosis_code.regex' => 'El código CIE-10 no es válido, p. ej. J06.9.',
            'notes.max' => 'Las notas no deben exceder los :max caracteres.',
            'documents.array' => 'Los documentos no son válidos.',
            'documents.max' => $this->attachedDocuments() > 0
                ? 'La ausencia ya tiene '.$this->attachedDocuments().' documentos: se pueden adjuntar hasta :max más.'
                : 'Se pueden adjuntar hasta :max documentos.',
            'documents.*.file' => 'El documento no es un archivo válido.',
            'documents.*.mimes' => 'Los documentos deben ser PDF, JPG o PNG.',
            'documents.*.max' => 'Cada documento puede pesar hasta 5 MB.',
        ];
    }
}
