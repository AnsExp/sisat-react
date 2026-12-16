<?php

namespace App\Http\Requests;

use App\Models\RiskMatrix;
use App\Support\CurrentCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Data of a version of the risk matrix of the current company.
 */
class RiskMatrixRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var RiskMatrix|null $matrix */
        $matrix = $this->route('riskMatrix');

        return [
            'version' => [
                'required', 'string', 'max:20',
                Rule::unique('risk_matrices', 'version')
                    ->where('company_id', CurrentCompany::get($this)?->id)
                    ->ignore($matrix?->id),
            ],
            'evaluated_on' => ['required', 'date_format:Y-m-d'],
            'review_on' => ['nullable', 'date_format:Y-m-d', 'after:evaluated_on'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Only when creating: start the new version with the hazards of the latest one.
            'copy_hazards' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.unique' => 'La empresa ya tiene una matriz con esta versión.',
            'review_on.after' => 'La fecha de revisión debe ser posterior a la de evaluación.',
        ];
    }
}
