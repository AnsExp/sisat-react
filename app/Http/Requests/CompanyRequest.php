<?php

namespace App\Http\Requests;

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
        return [
            'name' => ['required', 'string', 'max:255'],
            'ciiu.code' => ['required', 'exists:ciius,code'],
            'ruc' => ['required', 'string', 'max:13'],
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['required', 'string', 'email', Rule::unique('companies', 'email')->ignore($this->route('company'))],
        ];
    }
}
