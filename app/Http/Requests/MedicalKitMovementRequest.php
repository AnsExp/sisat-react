<?php

namespace App\Http\Requests;

use App\Enums\MedicalKitMovementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A movement of a medical kit. The quantity is always written without sign:
 * the units that come in or go out, or the units counted in an adjustment.
 * What goes out and what is corrected must say why.
 */
class MedicalKitMovementRequest extends FormRequest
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
        $isAdjustment = $this->input('type') === MedicalKitMovementType::ADJUSTMENT->value;

        return [
            'type' => ['required', Rule::enum(MedicalKitMovementType::class)],
            'quantity' => ['required', 'integer', 'min:'.($isAdjustment ? 0 : 1), 'max:'.MedicalKitRequest::MAX_QUANTITY],
            'notes' => [
                Rule::requiredIf($this->input('type') !== MedicalKitMovementType::INCOME->value),
                'nullable', 'string', 'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['notes.required' => 'Indique el motivo.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['type' => 'tipo', 'quantity' => 'cantidad', 'notes' => 'motivo'];
    }
}
