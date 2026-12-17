<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A day without work. Without company it is for every company (the
 * national holidays); with a company, only for it. With "once" it is only
 * that date; otherwise it repeats every year on the same day and month,
 * from the year of its date on.
 *
 * @property int $id
 * @property Carbon $date
 * @property string $name
 * @property bool $once
 * @property int|null $company_id
 * @property Company|null $company
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['date', 'once', 'name', 'company_id'])]
class Holiday extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'once' => 'boolean',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Holidays that apply to the company: those of every company and its
     * own. Without company, only those of every company.
     */
    #[Scope]
    protected function forCompany(Builder $query, Company|int|null $company): void
    {
        $companyId = $company instanceof Company ? $company->id : $company;

        $query->where(fn (Builder $query) => $query
            ->whereNull('company_id')
            ->when($companyId !== null, fn (Builder $query) => $query->orWhere('company_id', $companyId)));
    }

    /**
     * Holidays that may fall in the year: the ones of that date only in the
     * year, and the repeated ones registered that year or before.
     */
    #[Scope]
    protected function inYear(Builder $query, int $year): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->where('once', true)->whereYear('date', $year))
            ->orWhere(fn (Builder $query) => $query->where('once', false)->whereYear('date', '<=', $year)));
    }

    /**
     * Whether both holidays fall on the same day some year. They must have
     * the same day and month: two of a single date, in the same year; one of
     * a single date and a repeated one, if the single one is not before the
     * repeated one starts; two repeated ones, always.
     */
    public function overlaps(Holiday $other): bool
    {
        if ($this->date->format('m-d') !== $other->date->format('m-d')) {
            return false;
        }

        return match (true) {
            $this->once && $other->once => $this->date->year === $other->date->year,
            $this->once => $this->date->year >= $other->date->year,
            $other->once => $other->date->year >= $this->date->year,
            default => true,
        };
    }

    public function isGlobal(): bool
    {
        return $this->company_id === null;
    }

    /**
     * The day it falls in the year, or null if it does not: a holiday of a
     * single date only falls in its year, and a repeated one from its year
     * on (the 29th of February only in leap years).
     */
    public function occurrenceIn(int $year): ?CarbonImmutable
    {
        $date = CarbonImmutable::parse($this->date->toDateString());

        if ($this->once || $year === $date->year) {
            return $year === $date->year ? $date : null;
        }

        if ($year < $date->year || ($date->month === 2 && $date->day === 29 && ! checkdate(2, 29, $year))) {
            return null;
        }

        return $date->setDate($year, $date->month, $date->day);
    }
}
