<?php

use App\Enums\RiskLevel;
use App\Http\Controllers\CIIUSearchController;
use App\Models\CIIU;
use App\Models\User;

beforeEach(function () {
    CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo de cereales', 'level' => RiskLevel::LOW]);
    CIIU::forceCreate(['code' => 'C1010', 'description' => 'Procesamiento de carne', 'level' => RiskLevel::MEDIUM]);
    CIIU::forceCreate(['code' => 'F4100', 'description' => 'Construcción de edificios', 'level' => RiskLevel::HIGH]);
});

test('guests cannot search CIIU codes', function () {
    $this->getJson(route('ciius.search'))->assertUnauthorized();
});

test('CIIU codes can be searched by code or description', function (string $search, array $expectedCodes) {
    $this->actingAs(User::factory()->create());

    $this->getJson(route('ciius.search', ['search' => $search]))
        ->assertOk()
        ->assertJsonPath('data.*.code', $expectedCodes);
})->with([
    'code prefix' => ['C10', ['C1010']],
    'description' => ['carne', ['C1010']],
    'empty search' => ['', ['A0111', 'C1010', 'F4100']],
]);

test('CIIU search results are limited', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, CIIUSearchController::LIMIT + 5) as $number) {
        CIIU::forceCreate(['code' => sprintf('Z%04d', $number), 'description' => 'Otro', 'level' => RiskLevel::LOW]);
    }

    $this->getJson(route('ciius.search'))
        ->assertOk()
        ->assertJsonCount(CIIUSearchController::LIMIT, 'data');
});
