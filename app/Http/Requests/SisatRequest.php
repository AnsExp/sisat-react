<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SisatRequest extends FormRequest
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
            'company.id' => ['required', 'exists:companies,id', 'bail'],
            'module.slug' => ['required', 'exists:sist_modules,slug', 'bail'],
            'activity.slug' => ['required', 'exists:sist_activities,slug', 'bail'],
        ];
    }
}
