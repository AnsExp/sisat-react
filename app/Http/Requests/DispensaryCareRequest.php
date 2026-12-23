<?php

namespace App\Http\Requests;

use App\Enums\DispensaryCareDisposition;
use App\Enums\DispensaryCareType;
use App\Models\Cie;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * A care of the dispensary. The diagnosis is sent by its ICD-10 code. The
 * vital signs are all required, with the same ranges as in the FEMO.
 */
class DispensaryCareRequest extends FormRequest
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
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'type' => ['required', Rule::enum(DispensaryCareType::class)],
            'reason' => ['required', 'string', 'max:2000'],
            'evaluation_physical' => ['required', 'string', 'max:5000'],
            'diagnosis_code' => ['required', 'string', Rule::exists(Cie::class, 'code')],
            'disposition' => ['required', Rule::enum(DispensaryCareDisposition::class)],
            'next_date' => ['nullable', 'date_format:Y-m-d', 'after:date'],
            'vital_signs' => ['required', 'array'],
            'vital_signs.temperature' => ['required', 'numeric', 'between:30,45'],
            'vital_signs.blood_pressure' => ['required', 'string', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'vital_signs.heart_rate' => ['required', 'integer', 'between:20,250'],
            'vital_signs.respiratory_rate' => ['required', 'integer', 'between:5,80'],
            'vital_signs.oxygen_saturation' => ['required', 'integer', 'between:50,100'],
        ];
    }

    /**
     * Columns of the care, with the diagnosis as its id.
     *
     * @return array<string, mixed>
     */
    public function careAttributes(): array
    {
        return [
            ...$this->safe()->only(['date', 'type', 'reason', 'evaluation_physical', 'disposition']),
            'next_date' => $this->validated('next_date'),
            'cie_id' => Cie::where('code', $this->validated('diagnosis_code'))->value('id'),
        ];
    }

    /**
     * The vital signs, as numbers except the blood pressure.
     *
     * @return array<string, int|float|string>
     */
    public function vitalSigns(): array
    {
        return Arr::map(
            $this->validated('vital_signs'),
            fn (mixed $value) => is_numeric($value) ? $value + 0 : $value,
        );
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.before_or_equal' => 'La fecha de la atención no puede ser futura.',
            'next_date.after' => 'El próximo control debe ser posterior a la atención.',
            'diagnosis_code.required' => 'Seleccione el diagnóstico.',
            'vital_signs.blood_pressure.regex' => 'La presión arterial debe tener el formato 120/80.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'date' => 'fecha',
            'type' => 'tipo de atención',
            'reason' => 'motivo',
            'evaluation_physical' => 'evaluación física',
            'diagnosis_code' => 'diagnóstico',
            'disposition' => 'disposición',
            'next_date' => 'próximo control',
            'vital_signs.temperature' => 'temperatura',
            'vital_signs.blood_pressure' => 'presión arterial',
            'vital_signs.heart_rate' => 'frecuencia cardiaca',
            'vital_signs.respiratory_rate' => 'frecuencia respiratoria',
            'vital_signs.oxygen_saturation' => 'saturación de oxígeno',
        ];
    }
}
