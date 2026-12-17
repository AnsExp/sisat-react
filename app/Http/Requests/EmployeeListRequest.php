<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class EmployeeListRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Invalid filters are ignored instead of failing the request, so there
     * are no validation rules.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Reads the filters of the employees list from the query string. Invalid
     * values are ignored instead of failing the request.
     *
     * @return array{
     *     search: string|null,
     *     workspace_id: int|null,
     *     position_id: int|null,
     *     gender: string|null,
     *     min_age: int|null,
     *     max_age: int|null,
     *     femo: 'pending'|'expired'|'up_to_date'|'expiring'|null,
     *     femo_months: int|null,
     *     status: 'dismissed'|null,
     *     sort: string,
     *     direction: string,
     * }
     */
    public function filters(): array
    {
        $positiveInteger = fn (string $key): ?int => filter_var(
            $this->query($key),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        ) ?: null;

        $age = function (string $key): ?int {
            $age = filter_var($this->query($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 120]]);

            return $age === false ? null : $age;
        };

        $sort = $this->query('sort');
        $femo = in_array($this->query('femo'), ['pending', 'expired', 'up_to_date', 'expiring'], true) ? $this->query('femo') : null;

        return [
            'search' => Str::limit(trim((string) $this->query('search')), 100, '') ?: null,
            'workspace_id' => $positiveInteger('workspace_id'),
            'position_id' => $positiveInteger('position_id'),
            'gender' => Gender::tryFrom((string) $this->query('gender'))?->value,
            'min_age' => $age('min_age'),
            'max_age' => $age('max_age'),
            'femo' => $femo,
            'femo_months' => $femo === 'expiring'
                ? (filter_var($this->query('femo_months'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => Employee::FEMO_EXPIRING_MAX_MONTHS]]) ?: Employee::FEMO_EXPIRING_MONTHS)
                : null,
            'status' => $this->query('status') === 'dismissed' ? 'dismissed' : null,
            'sort' => in_array($sort, Employee::SORTABLE, true) ? $sort : 'name',
            'direction' => $this->query('direction') === 'desc' ? 'desc' : 'asc',
        ];
    }
}
