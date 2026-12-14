<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompanyLogoRequest extends FormRequest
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
            'logo' => ['required', 'file', 'mimes:jpg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.required' => 'Selecciona una imagen.',
            'logo.file' => 'La imagen no se pudo subir.',
            'logo.uploaded' => 'La imagen no se pudo subir. Comprueba que no pese más de 2 MB.',
            'logo.mimes' => 'El logo debe ser una imagen JPG, PNG o WebP.',
            'logo.extensions' => 'El logo debe ser una imagen JPG, PNG o WebP.',
            'logo.max' => 'El logo no debe pesar más de 2 MB.',
        ];
    }
}
