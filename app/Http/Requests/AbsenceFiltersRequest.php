<?php

namespace App\Http\Requests;

use App\Enums\AbsenceCause;
use App\Http\Requests\Concerns\ParsesPeriods;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters of the absences list and the period of their dashboard. Like the
 * other list filters, invalid values are ignored instead of failing the
 * request.
 */
class AbsenceFiltersRequest extends FormRequest
{
    use ParsesPeriods;

    /**
     * Most periods the dashboard compares at once.
     */
    public const MAX_PERIODS = 4;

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
     * Filters of the list (?search=&cause=&from=&to=). The dates are
     * independent: absences with some day on or after `from` and on or
     * before `to`.
     *
     * @return array{search: string|null, cause: string|null, from: string|null, to: string|null}
     */
    public function filters(): array
    {
        $search = trim((string) $this->query('search', ''));
        $from = $this->parseDate($this->query('from'));
        $to = $this->parseDate($this->query('to'));

        if ($from && $to && $from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [
            'search' => $search === '' ? null : mb_substr($search, 0, 100),
            'cause' => AbsenceCause::tryFrom((string) $this->query('cause'))?->value,
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
        ];
    }

    /**
     * Periods of the dashboard to compare, by start date and at most
     * MAX_PERIODS (?periods[0][from]=...&periods[0][to]=...). Without a
     * valid one, the current year up to today.
     *
     * @return list<array{from: CarbonImmutable, to: CarbonImmutable}>
     */
    public function periods(): array
    {
        return $this->periodsFromQuery(self::MAX_PERIODS);
    }
}
