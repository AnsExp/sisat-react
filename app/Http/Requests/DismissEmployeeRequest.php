<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The day the employee of the route was dismissed: not in the future nor
 * before their hire date.
 */
class DismissEmployeeRequest extends FormRequest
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
        /** @var Employee $employee */
        $employee = $this->route('employee');

        return [
            'fired_at' => array_filter([
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
                $employee->hired_at ? 'after_or_equal:'.$employee->hired_at->toDateString() : null,
            ]),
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
            'fired_at.required' => 'Ingresa la fecha de despido.',
            'fired_at.date_format' => 'La fecha de despido no es válida.',
            'fired_at.before_or_equal' => 'La fecha de despido no puede ser futura.',
            'fired_at.after_or_equal' => 'La fecha de despido no puede ser anterior a la fecha de ingreso.',
        ];
    }
}
