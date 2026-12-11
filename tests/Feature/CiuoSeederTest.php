<?php

use App\Models\Ciuo;
use Database\Seeders\CiuoSeeder;

test('the ciuo catalog is seeded in spanish without duplicates', function () {
    $this->seed(CiuoSeeder::class);
    $this->seed(CiuoSeeder::class);

    expect(Ciuo::count())->toBe(619)
        ->and(Ciuo::where('level', 4)->count())->toBe(436)
        ->and(Ciuo::firstWhere('code', '4110')->title)->toBe('Oficinistas generales')
        ->and(Ciuo::firstWhere('code', '0310')->level)->toBe(4);
});
