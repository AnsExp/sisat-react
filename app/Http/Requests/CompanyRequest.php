<?php

namespace App\Http\Requests;

use App\Rules\EcuadorianIdCard;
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

            'ceo.full_name' => ['required', 'string', 'max:255'],
            'ceo.id_card' => ['required', 'string', new EcuadorianIdCard],
            'ceo.position' => ['required', 'string', 'max:100'],
            'ceo.email' => ['nullable', 'string', 'email', 'max:255'],
            'ceo.phone' => ['nullable', 'string', 'max:20'],
            'ceo.appointed_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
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

            'ceo.full_name.required' => 'El nombre del representante legal es obligatorio.',
            'ceo.full_name.max' => 'El nombre del representante legal no debe exceder los :max caracteres.',
            'ceo.id_card.required' => 'La cédula del representante legal es obligatoria.',
            'ceo.position.required' => 'El cargo del representante legal es obligatorio.',
            'ceo.position.max' => 'El cargo no debe exceder los :max caracteres.',
            'ceo.email.email' => 'El correo del representante legal debe tener un formato válido.',
            'ceo.phone.max' => 'El teléfono no debe exceder los :max caracteres.',
            'ceo.appointed_at.date_format' => 'La fecha de nombramiento no es válida.',
            'ceo.appointed_at.before_or_equal' => 'La fecha de nombramiento no puede ser futura.',
        ];
    }
}
