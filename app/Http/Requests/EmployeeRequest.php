<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Rules\EcuadorianIdCard;
use App\Support\CurrentCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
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
        $employee = $this->route('employee');

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'second_first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'second_last_name' => ['nullable', 'string', 'max:255'],
            'id_card' => ['required', 'string', new EcuadorianIdCard, Rule::unique('employees', 'id_card')->ignore($employee)],
            'birthday' => ['required', 'date'],
            'hired_at' => ['required', 'date', 'after:birthday', 'before_or_equal:today'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'workspace.id' => [
                'required',
                Rule::exists('workspaces', 'id')->where('company_id', CurrentCompany::get($this)?->id),
            ],
            'position.id' => [
                'required',
                Rule::exists('positions', 'id')->where('workspace_id', $this->input('workspace.id')),
            ],
            'ciuo.code' => ['nullable', 'string', 'exists:ciuos,code'],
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
            'first_name.required' => 'El primer nombre es obligatorio.',
            'first_name.max' => 'El primer nombre no debe exceder los :max caracteres.',
            'second_first_name.max' => 'El segundo nombre no debe exceder los :max caracteres.',

            'last_name.required' => 'El primer apellido es obligatorio.',
            'last_name.max' => 'El primer apellido no debe exceder los :max caracteres.',
            'second_last_name.max' => 'El segundo apellido no debe exceder los :max caracteres.',

            'id_card.required' => 'La cédula es obligatoria.',
            'id_card.max' => 'La cédula no debe exceder los :max caracteres.',
            'id_card.unique' => 'Ya existe un empleado con esta cédula. Si fue despedido, búscalo en «Despedidos» y readmítelo.',

            'birthday.required' => 'La fecha de nacimiento es obligatoria.',
            'birthday.date' => 'La fecha de nacimiento no es válida.',
            'birthday.before' => 'La fecha de nacimiento debe ser anterior a hoy.',

            'hired_at.required' => 'La fecha de ingreso es obligatoria.',
            'hired_at.date' => 'La fecha de ingreso no es válida.',
            'hired_at.after' => 'La fecha de ingreso debe ser posterior a la fecha de nacimiento.',
            'hired_at.before_or_equal' => 'La fecha de ingreso no puede ser futura.',

            'phone.max' => 'El teléfono no debe exceder los :max caracteres.',

            'email.email' => 'El correo electrónico debe tener un formato válido.',
            'email.max' => 'El correo electrónico no debe exceder los :max caracteres.',

            'gender.enum' => 'El género seleccionado no es válido.',

            'workspace.id.required' => 'Selecciona el área de trabajo.',
            'workspace.id.exists' => 'El área de trabajo no pertenece a la empresa.',

            'position.id.required' => 'Selecciona el cargo.',
            'position.id.exists' => 'El cargo no pertenece al área de trabajo seleccionada.',

            'ciuo.code.exists' => 'El código CIUO seleccionado no es válido.',
        ];
    }
}
