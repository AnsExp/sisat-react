<?php

namespace App\Http\Requests;

use App\Enums\EmployeeDocumentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A document uploaded from the page of the employee.
 */
class EmployeeDocumentRequest extends FormRequest
{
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
            'type' => ['required', Rule::enum(EmployeeDocumentType::class)->only(EmployeeDocumentType::uploadableBy($this->user()))],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Selecciona el tipo de documento.',
            'type.enum' => 'No puedes subir ese tipo de documento.',
            'date.required' => 'Ingresa la fecha del documento.',
            'date.date_format' => 'La fecha del documento no es válida.',
            'date.before_or_equal' => 'La fecha del documento no puede ser futura.',
            'document.required' => 'Selecciona el archivo.',
            'document.uploaded' => 'No se pudo subir el archivo: puede ser demasiado grande.',
            'document.file' => 'El documento no es un archivo válido.',
            'document.mimes' => 'El documento debe ser PDF, JPG o PNG.',
            'document.max' => 'El documento puede pesar hasta 5 MB.',
        ];
    }
}
