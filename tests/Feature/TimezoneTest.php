<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

test('the day is the one in Ecuador, also after 19:00', function () {
    $this->travelTo(Carbon::parse('2026-12-24 01:30:00', 'UTC'));

    expect(today()->toDateString())->toBe('2026-12-23')
        ->and(now()->toIso8601String())->toBe('2026-12-23T20:30:00-05:00')
        ->and(Validator::make(['date' => '2026-12-23'], ['date' => 'before_or_equal:today'])->passes())->toBeTrue()
        ->and(Validator::make(['date' => '2026-12-24'], ['date' => 'before_or_equal:today'])->passes())->toBeFalse();
});
