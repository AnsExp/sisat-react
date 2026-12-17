<?php

namespace App\Http\Requests;

use App\Models\Holiday;
use App\Support\CurrentCompany;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A holiday of the current company: from the holidays page only the own
 * ones are registered. Those of every company are loaded by HolidaySeeder.
 * There can not be two holidays on the same day, counting those of every
 * company and the repeated ones.
 */
class HolidayRequest extends FormRequest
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
        $companyId = CurrentCompany::get($this)?->id;
        /** @var Holiday|null $holiday */
        $holiday = $this->route('holiday');

        return [
            'name' => ['required', 'string', 'max:255'],
            'date' => [
                'bail',
                'required',
                'date',
                // One holiday a day: neither on a holiday of every company
                // nor on another of the company, counting the repeated ones.
                function (string $attribute, mixed $value, Closure $fail) use ($companyId, $holiday) {
                    if (strtotime((string) $value) === false) {
                        return;
                    }

                    $candidate = new Holiday(['date' => $value, 'once' => $this->boolean('once')]);
                    $taken = Holiday::query()
                        ->forCompany($companyId)
                        ->whereMonth('date', $candidate->date->month)
                        ->whereDay('date', $candidate->date->day)
                        ->when($holiday, fn (Builder $query) => $query->whereKeyNot($holiday->id))
                        ->get()
                        ->first(fn (Holiday $other) => $candidate->overlaps($other));

                    if ($taken !== null) {
                        $scope = $taken->isGlobal() ? 'feriado de todas las empresas' : 'día festivo de la empresa';
                        $fail("Esa fecha ya es «{$taken->name}» ({$scope}): no puede haber dos días festivos el mismo día.");
                    }
                },
            ],
            'once' => ['boolean'],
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
            'name.required' => 'El nombre del día festivo es obligatorio.',
            'name.max' => 'El nombre no debe exceder los :max caracteres.',
            'date.required' => 'La fecha es obligatoria.',
            'date.date' => 'La fecha no es válida.',
        ];
    }
}
