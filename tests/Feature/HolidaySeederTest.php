<?php

use App\Models\Holiday;
use Database\Seeders\HolidaySeeder;

test('the seeder loads the national holidays for every company and can run again', function () {
    $this->seed(HolidaySeeder::class);
    $this->seed(HolidaySeeder::class);

    expect(Holiday::count())->toBe(14)
        ->and(Holiday::whereNotNull('company_id')->exists())->toBeFalse()
        ->and(Holiday::where('once', false)->count())->toBe(8)
        ->and(Holiday::where('name', 'Viernes Santo')->get()->map(fn (Holiday $holiday) => $holiday->date->toDateString())->sort()->values()->all())
        ->toBe(['2026-04-03', '2027-03-26']);
});
