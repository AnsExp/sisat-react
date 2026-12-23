<?php

namespace App\Http\Requests;

use App\Models\MedicalKit;
use App\Support\CurrentCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * A medication of the current company, new or the one of the route. The
 * stock is only given when it is new; later it changes with movements.
 */
class MedicalKitRequest extends FormRequest
{
    /**
     * Most units a kit holds or a movement moves.
     */
    public const MAX_QUANTITY = 100000;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['medication', 'presentation', 'unit'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Str::squish($this->input($field))]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'medication' => ['required', 'string', 'max:255'],
            'presentation' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:'.self::MAX_QUANTITY],
            ...($this->kit() ? [] : ['stock' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_QUANTITY]]),
        ];
    }

    /**
     * The company does not have the same medication twice, whatever the case.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $isSame = fn (MedicalKit $kit) => collect(['medication', 'presentation', 'unit'])
                    ->every(fn (string $field) => Str::lower($kit->{$field}) === Str::lower($this->input($field)));

                $isTaken = MedicalKit::query()
                    ->where('company_id', CurrentCompany::get($this)->id)
                    ->when($this->kit(), fn ($query, MedicalKit $kit) => $query->whereKeyNot($kit->id))
                    ->get(['id', 'medication', 'presentation', 'unit'])
                    ->contains($isSame);

                if ($isTaken) {
                    $validator->errors()->add('medication', 'Ese medicamento ya está registrado con la misma presentación y unidad.');
                }
            },
        ];
    }

    /**
     * @return array{medication: string, presentation: string, unit: string, min_stock: int}
     */
    public function kitAttributes(): array
    {
        return [
            ...$this->safe()->only(['medication', 'presentation', 'unit']),
            'min_stock' => $this->integer('min_stock'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'medication' => 'medicamento',
            'presentation' => 'presentación',
            'unit' => 'unidad',
            'min_stock' => 'stock mínimo',
            'stock' => 'stock inicial',
        ];
    }

    private function kit(): ?MedicalKit
    {
        return $this->route('medicalKit');
    }
}
