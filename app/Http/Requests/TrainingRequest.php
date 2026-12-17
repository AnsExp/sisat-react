<?php

namespace App\Http\Requests;

use App\Enums\Month;
use App\Models\Training;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Programs a training, or changes its program: topic, month of the year and
 * how many workers are called. An executed training can not call fewer
 * workers than took part.
 */
class TrainingRequest extends FormRequest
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
        /** @var Training|null $training */
        $training = $this->route('training');

        return [
            'activity' => ['required', 'string', 'max:160'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', Rule::enum(Month::class)],
            'called' => ['required', 'integer', 'min:'.max(1, $training?->participants ?? 0)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activity.required' => 'El tema de la capacitación es obligatorio.',
            'activity.max' => 'El tema no debe exceder los :max caracteres.',
            'year.*' => 'El año no es válido.',
            'month.required' => 'Selecciona el mes.',
            'month.*' => 'El mes no es válido.',
            'called.required' => 'Indica cuántos trabajadores se convocan.',
            'called.min' => 'Los convocados deben ser al menos :min.',
            'called.*' => 'Los convocados no son válidos.',
        ];
    }
}
