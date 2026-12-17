<?php

namespace App\Http\Requests;

use App\Enums\TrainingMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registers, or corrects, the execution of a training: date, modality,
 * participants, evaluated and approved, and optionally the evidence.
 */
class TrainingExecutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'executed_at' => ['required', 'date', 'before_or_equal:today'],
            'mode' => ['required', Rule::enum(TrainingMode::class)],
            'participants' => ['required', 'integer', 'min:0'],
            'evaluated' => ['required', 'integer', 'min:0', 'lte:participants'],
            'approved' => ['required', 'integer', 'min:0', 'lte:evaluated'],
            'document' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'executed_at.required' => 'La fecha de ejecución es obligatoria.',
            'executed_at.date' => 'La fecha de ejecución no es válida.',
            'executed_at.before_or_equal' => 'La fecha de ejecución no puede ser posterior a hoy.',
            'mode.*' => 'Selecciona si la capacitación fue interna o externa.',
            'participants.required' => 'Indica cuántos trabajadores participaron.',
            'participants.*' => 'Los participantes deben ser 0 o más.',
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
}
