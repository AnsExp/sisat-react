<?php

namespace App\Http\Requests;

use App\Enums\DispensaryCareType;
use App\Http\Requests\Concerns\ParsesPeriods;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters of the list of cares (?search=&type=&from=&to=) and the period of
 * their dashboard (?from=&to=). Invalid values are ignored instead of failing
 * the request.
 */
class DispensaryCareFiltersRequest extends FormRequest
{
    use ParsesPeriods;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Invalid filters are ignored, so there are no validation rules.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array{search: string|null, type: string|null, from: string|null, to: string|null}
     */
    public function filters(): array
    {
        $type = $this->query('type');

        return [
            'search' => mb_substr($this->string('search')->squish()->value(), 0, 100) ?: null,
            'type' => is_string($type) ? DispensaryCareType::tryFrom($type)?->value : null,
            'from' => $this->parseDate($this->query('from'))?->toDateString(),
            'to' => $this->parseDate($this->query('to'))?->toDateString(),
        ];
    }

    /**
     * Period of the dashboard. Without a valid one, the current year up to
     * today.
     *
     * @return array{from: CarbonImmutable, to: CarbonImmutable}
     */
    public function period(): array
    {
        return $this->parsePeriod($this->query('from'), $this->query('to'))
            ?? ['from' => today()->toImmutable()->startOfYear(), 'to' => today()->toImmutable()];
    }
}
