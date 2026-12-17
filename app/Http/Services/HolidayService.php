<?php

namespace App\Http\Services;

use App\Http\Requests\HolidayRequest;
use App\Models\Company;
use App\Models\Holiday;
use Illuminate\Support\Collection;

class HolidayService
{
    /**
     * Holidays that fall in the year for the company, by date: those of
     * every company and its own, the repeated ones moved to that year.
     *
     * @return Collection<int, array{holiday: Holiday, date: string}>
     */
    public function inYear(Company $company, int $year): Collection
    {
        return Holiday::query()
            ->forCompany($company)
            ->inYear($year)
            ->get()
            ->map(fn (Holiday $holiday) => ['holiday' => $holiday, 'date' => $holiday->occurrenceIn($year)?->toDateString()])
            ->filter(fn (array $item) => $item['date'] !== null)
            ->sortBy([
                ['date', 'asc'],
                fn (array $a, array $b) => strcmp($a['holiday']->name, $b['holiday']->name),
            ])
            ->values();
    }

    public function store(HolidayRequest $request, Company $company): Holiday
    {
        return Holiday::create($this->attributes($request, $company));
    }

    public function update(HolidayRequest $request, Holiday $holiday, Company $company): Holiday
    {
        $holiday->update($this->attributes($request, $company));

        return $holiday;
    }

    /**
     * Whether the holiday can be changed or deleted from the company: only
     * its own. Those of every company are not changed from the holidays
     * page, not even by the super admin (see HolidaySeeder).
     */
    public function canManage(Holiday $holiday, Company $company): bool
    {
        return $holiday->company_id === $company->id;
    }

    /**
     * @return array{name: string, date: string, once: bool, company_id: int|null}
     */
    private function attributes(HolidayRequest $request, Company $company): array
    {
        return [
            'name' => $request->string('name')->squish()->toString(),
            'date' => $request->date('date')->toDateString(),
            'once' => $request->boolean('once'),
            'company_id' => $company->id,
        ];
    }
}
