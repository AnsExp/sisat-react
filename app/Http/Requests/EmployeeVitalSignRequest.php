<?php

namespace App\Http\Requests;

use App\Enums\BloodType;
use App\Enums\Laterality;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeVitalSignRequest extends FormRequest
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
            'height' => ['nullable', 'numeric', 'between:30,250'],
            'weight' => ['nullable', 'numeric', 'between:1,400'],
            'laterality' => ['nullable', Rule::enum(Laterality::class)],
            'blood_type' => ['nullable', Rule::enum(BloodType::class)],
        ];
    }
}
