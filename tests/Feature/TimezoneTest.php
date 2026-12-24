<?php

use App\Models\Holiday;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

test('the day is the one in Ecuador, also after 19:00', function () {
    $this->travelTo(Carbon::parse('2026-12-24 01:30:00', 'UTC'));

    expect(today()->toDateString())->toBe('2026-12-23')
        ->and(now()->toIso8601String())->toBe('2026-12-23T20:30:00-05:00')
        ->and(Validator::make(['date' => '2026-12-23'], ['date' => 'before_or_equal:today'])->passes())->toBeTrue()
        ->and(Validator::make(['date' => '2026-12-24'], ['date' => 'before_or_equal:today'])->passes())->toBeFalse();
});

test('the migration converts the stored moments and leaves the plain dates alone', function () {
    $user = User::factory()->create();
    $holiday = Holiday::create(['name' => 'Navidad', 'date' => '2026-12-25']);
    $stored = [
        'created_at' => '2026-12-24 01:30:00',
        'updated_at' => '2026-12-18 00:00:00',
        'email_verified_at' => null,
    ];
    $values = fn () => (array) DB::table('users')->where('id', $user->id)->first(array_keys($stored));
    $day = fn () => DB::table('holidays')->where('id', $holiday->id)->value('date');
    $dayBefore = $day();
    DB::table('users')->where('id', $user->id)->update($stored);

    $migration = require database_path('migrations/2026_12_24_100000_convert_timestamps_from_utc_to_ecuador.php');

    $migration->up();
    expect($values())->toBe([...$stored, 'created_at' => '2026-12-23 20:30:00'])
        ->and($day())->toBe($dayBefore);

    $migration->down();
    expect($values())->toBe($stored);
});
