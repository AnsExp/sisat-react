<?php

namespace App\Http\Requests;

use App\Enums\ControlType;
use App\Enums\HazardConsequence;
use App\Enums\HazardStatus;
use App\Enums\HazardType;
use App\Enums\Probability;
use App\Support\CurrentCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A hazard of the risk matrix. The area must be of the current company and
 * the position of that area.
 */
class HazardRequest extends FormRequest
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
        return [
            'workspace_id' => [
                'nullable', 'integer',
                Rule::exists('workspaces', 'id')->where('company_id', CurrentCompany::get($this)?->id),
            ],
            'position_id' => [
                'nullable', 'integer', 'prohibited_if:workspace_id,null',
                Rule::exists('positions', 'id')->where('workspace_id', $this->input('workspace_id')),
            ],
            'process' => ['nullable', 'string', 'max:255'],
            'hazard_type' => ['required', Rule::enum(HazardType::class)],
            'risk_factor' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'exposed_workers' => ['required', 'integer', 'min:1', 'max:100000'],
            'probability' => ['required', Rule::enum(Probability::class)],
            'consequence' => ['required', Rule::enum(HazardConsequence::class)],
            'controls' => ['nullable', 'array', 'max:20'],
            'controls.*.type' => ['required', Rule::enum(ControlType::class)],
            'controls.*.description' => ['required', 'string', 'max:500'],
            'responsible' => ['nullable', 'string', 'max:255'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(HazardStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'workspace_id.exists' => 'El área no pertenece a la empresa.',
            'position_id.exists' => 'El puesto no pertenece al área elegida.',
            'position_id.prohibited_if' => 'Elige primero el área del puesto.',
            'controls.*.description.required' => 'Describe el control.',
        ];
    }
}
