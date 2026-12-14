<?php

namespace App\Http\Requests;

use App\Support\CurrentCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyRequest extends FormRequest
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
        $company = $this->route('company');

        if ($this->isMethod('put') && $company === null) {
            $company = CurrentCompany::get($this);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'ciiu.code' => ['required', 'exists:ciius,code'],
            'ruc' => ['required', 'string', 'max:13'],
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['required', 'string', 'email', Rule::unique('companies', 'email')->ignore($company)],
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
            'name.required' => 'El nombre de la empresa es obligatorio.',
            'name.string' => 'El nombre de la empresa debe ser una cadena de texto.',
            'name.max' => 'El nombre de la empresa no debe exceder los :max caracteres.',

            'ciiu.code.required' => 'El código CIIU es obligatorio.',
            'ciiu.code.exists' => 'El código CIIU seleccionado no es válido.',

            'ruc.required' => 'El RUC es obligatorio.',
            'ruc.string' => 'El RUC debe ser una cadena de texto.',
            'ruc.max' => 'El RUC no debe exceder los :max caracteres.',

            'address.string' => 'La dirección debe ser una cadena de texto.',
            'address.max' => 'La dirección no debe exceder los :max caracteres.',

            'email.required' => 'El correo electrónico es obligatorio.',
            'email.string' => 'El correo electrónico debe ser una cadena de texto.',
            'email.email' => 'El correo electrónico debe tener un formato válido.',
            'email.unique' => 'Este correo electrónico ya está registrado en otra empresa.',
        ];
    }
}
