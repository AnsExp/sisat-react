<?php

use App\Models\Company;
use Database\Seeders\CiiuSeeder;
use Database\Seeders\CiuoSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\VulnerabilityGroupSeeder;

test('the client companies are seeded with their ciiu and some staff, once', function () {
    $this->seed([CiiuSeeder::class, CiuoSeeder::class, VulnerabilityGroupSeeder::class, CompanySeeder::class]);

    $companies = Company::with('ciiu')->withCount('employees')->get();

    expect($companies)->toHaveCount(count(CompanySeeder::COMPANIES))
        ->and($companies->pluck('ruc')->sort()->values()->all())->toBe(collect(CompanySeeder::COMPANIES)->pluck('ruc')->sort()->values()->all())
        ->and($companies->firstWhere('ruc', '0990389225001')->ciiu->code)->toBe('C2432.01')
        ->and($companies->every(fn (Company $company) => $company->employees_count >= 15))->toBeTrue();

    $employees = $companies->sum('employees_count');
    $this->seed(CompanySeeder::class);

    expect(Company::count())->toBe(count(CompanySeeder::COMPANIES))
        ->and(Company::withCount('employees')->get()->sum('employees_count'))->toBe($employees);
});
