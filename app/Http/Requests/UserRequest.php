<?php

namespace App\Http\Requests;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\CompanyRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * User created or edited by a super admin. The password is required only for
 * a new user; when editing, an empty password keeps the current one. A user
 * that is not a super admin needs at least one company with its roles,
 * sent as `companies[i][id]` and `companies[i][roles][]`.
 */
class UserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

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
        $user = $this->route('user');
        $passwordRules = $this->passwordRules();

        if ($user instanceof User) {
            $passwordRules[0] = 'nullable';
        }

        return [
            ...$this->profileRules($user?->id),
            'password' => $passwordRules,
            'is_super_admin' => ['boolean'],
            'companies' => ['array', Rule::requiredIf(! $this->boolean('is_super_admin'))],
            'companies.*.id' => ['required', 'integer', 'distinct', 'exists:companies,id'],
            'companies.*.roles' => ['required', 'array', 'min:1'],
            'companies.*.roles.*' => [Rule::enum(CompanyRole::class)],
        ];
    }

    /**
     * A super admin cannot take away their own access, so the system always
     * keeps someone who can manage it.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->route('user');

                if ($user instanceof User && $user->is($this->user()) && ! $this->boolean('is_super_admin')) {
                    $validator->errors()->add('is_super_admin', 'No puedes quitarte el rol de super administrador.');
                }
            },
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
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no debe exceder los :max caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico debe tener un formato válido.',
            'email.max' => 'El correo electrónico no debe exceder los :max caracteres.',
            'email.unique' => 'Ya existe un usuario con este correo electrónico.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'companies.required' => 'Asigna al menos una empresa con sus roles.',
            'companies.*.id.required' => 'Selecciona la empresa.',
            'companies.*.id.distinct' => 'La empresa está repetida.',
            'companies.*.id.exists' => 'La empresa seleccionada no existe.',
            'companies.*.roles.required' => 'Selecciona al menos un rol en la empresa.',
            'companies.*.roles.min' => 'Selecciona al menos un rol en la empresa.',
            'companies.*.roles.*.enum' => 'El rol seleccionado no es válido.',
        ];
    }
}
