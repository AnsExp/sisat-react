<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Working days of a company: Monday to Friday, except the holidays of every
 * company and its own (see Holiday). The legal terms in working days (the
 * notice of an accident to the IESS) are counted with it.
 *
 * The holidays of each year are read once per request: get an instance with
 * for(), which keeps it in the request.
 */
final class WorkingDays
{
    private const ATTRIBUTE = 'working-days';

    /**
     * Holidays already read, by year: list of Y-m-d => name.
     *
     * @var array<int, array<string, string>>
     */
    private array $holidays = [];

    private function __construct(private readonly ?int $companyId) {}

    /**
     * The working days of the company, or with only the holidays of every
     * company when there is none.
     */
    public static function for(Company|int|null $company): self
    {
        $companyId = $company instanceof Company ? $company->id : $company;
        $key = self::ATTRIBUTE.'.'.($companyId ?? 'all');
        $attributes = request()->attributes;

        if (! $attributes->has($key)) {
            $attributes->set($key, new self($companyId));
        }

        return $attributes->get($key);
    }

    public function isWorkingDay(CarbonInterface $date): bool
    {
        return ! $date->isWeekend() && ! array_key_exists($date->toDateString(), $this->holidaysIn($date->year));
    }

    /**
     * The working day that is $days working days after the date (the date
     * itself does not count).
     */
    public function addWorkingDays(CarbonInterface $date, int $days): CarbonImmutable
    {
        $day = CarbonImmutable::parse($date->toDateString());

        while ($days > 0) {
            $day = $day->addDay();

            if ($this->isWorkingDay($day)) {
                $days--;
            }
        }

        return $day;
    }

    /**
     * Holidays of the company in the year, by Y-m-d.
     *
     * @return array<string, string>
     */
    public function holidaysIn(int $year): array
    {
        return $this->holidays[$year] ??= Holiday::query()
            ->forCompany($this->companyId)
            ->inYear($year)
            ->get()
            ->mapWithKeys(fn (Holiday $holiday) => [$holiday->occurrenceIn($year)?->toDateString() => $holiday->name])
            ->forget('')
            ->all();
    }
}
