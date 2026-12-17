<?php

use App\Models\Holiday;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->company = createRoleCompany('Acme');
    $this->other = createRoleCompany('Zeta');
});

test('working days skip the weekends and the holidays of every company and its own', function () {
    Holiday::create(['date' => '2020-12-25', 'name' => 'Navidad', 'once' => false]);
    Holiday::create(['date' => '2020-01-01', 'name' => 'Año Nuevo', 'once' => false]);
    Holiday::create(['date' => '2026-12-28', 'name' => 'Aniversario', 'company_id' => $this->company->id, 'once' => true]);
    Holiday::create(['date' => '2026-12-29', 'name' => 'Aniversario Zeta', 'company_id' => $this->other->id, 'once' => true]);

    $accident = CarbonImmutable::parse('2026-12-22');

    // Tuesday 22: 23, 24, (25 Christmas), 28 … 31, (1 New Year), 4, 5.
    expect(WorkingDays::for(null)->addWorkingDays($accident, 10)->toDateString())->toBe('2027-01-07')
        // Its own anniversary on Monday 28 adds a day; the one of Zeta does not.
        ->and(WorkingDays::for($this->company)->addWorkingDays($accident, 10)->toDateString())->toBe('2027-01-08')
        ->and(WorkingDays::for($this->company)->isWorkingDay(CarbonImmutable::parse('2026-12-29')))->toBeTrue()
        ->and(WorkingDays::for($this->other)->isWorkingDay(CarbonImmutable::parse('2026-12-29')))->toBeFalse()
        ->and(WorkingDays::for(null)->isWorkingDay(CarbonImmutable::parse('2026-12-26')))->toBeFalse();
});

test('a holiday of a single date falls only in its year, and a repeated one from its year on', function () {
    $once = Holiday::make(['date' => '2026-02-16', 'name' => 'Carnaval', 'once' => true]);
    $repeated = Holiday::make(['date' => '2024-10-09', 'name' => 'Independencia de Guayaquil', 'once' => false]);
    $leap = Holiday::make(['date' => '2024-02-29', 'name' => 'Bisiesto', 'once' => false]);

    expect($once->occurrenceIn(2026)?->toDateString())->toBe('2026-02-16')
        ->and($once->occurrenceIn(2027))->toBeNull()
        ->and($repeated->occurrenceIn(2023))->toBeNull()
        ->and($repeated->occurrenceIn(2024)?->toDateString())->toBe('2024-10-09')
        ->and($repeated->occurrenceIn(2031)?->toDateString())->toBe('2031-10-09')
        ->and($leap->occurrenceIn(2025))->toBeNull()
        ->and($leap->occurrenceIn(2028)?->toDateString())->toBe('2028-02-29');
});
