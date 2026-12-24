<?php

use App\Http\Services\DispensaryCareService;
use App\Http\Services\DispensaryDashboardService;
use App\Http\Services\MedicalKitService;
use App\Models\Cie;
use App\Models\Company;
use App\Models\DispensaryCare;
use App\Models\Employee;
use App\Models\MedicalKit;
use App\Models\User;
use App\Support\PeriodBuckets;
use Carbon\CarbonImmutable;
use Database\Seeders\DispensaryCareSeeder;
use Database\Seeders\MedicalKitSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-23 12:00');
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
    $this->cut = Cie::create(['code' => 'S61.0', 'description' => 'Herida de dedo(s) de la mano']);
    $this->flu = Cie::create(['code' => 'J11.1', 'description' => 'Influenza']);
    $this->kit = app(MedicalKitService::class)->store($this->company, [
        'medication' => 'Paracetamol', 'presentation' => '500 mg', 'unit' => 'Tableta', 'min_stock' => 2,
    ], 100, null);
});

function dashboardEmployee(Company $company, string $name, int $sequence, ?string $area = null): Employee
{
    return Employee::forceCreate([
        'key' => Employee::generateKey(), 'first_name' => $name, 'last_name' => 'Pérez', 'id_card' => validIdCard($sequence),
        'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $company->id,
        'workspace_id' => $area ? $company->workspaces()->firstOrCreate(['name' => $area])->id : null,
    ]);
}

function dashboardCare(Employee $employee, string $date, Cie $cie, string $type = 'morbidity', string $disposition = 'return_to_work', int $units = 0): void
{
    app(DispensaryCareService::class)->store($employee, [
        'date' => $date, 'type' => $type, 'disposition' => $disposition, 'cie_id' => $cie->id,
        'reason' => 'Motivo', 'evaluation_physical' => 'Evaluación',
    ], ['heart_rate' => 72], $units ? [['medical_kit_id' => test()->kit->id, 'quantity' => $units]] : []);
}

/**
 * @param  array<string, string>  $query
 * @return array<string, mixed>
 */
function dispensaryStats(array $query = []): array
{
    $user = User::factory()->create();
    assignCompanyRole($user, test()->company, 'medical');
    $stats = [];

    test()->actingAs($user)->get(route('dispensary.dashboard', $query))->assertOk()
        ->assertInertia(function (Assert $page) use (&$stats) {
            $page->component('dispensary/dashboard')->missing('stats')
                ->loadDeferredProps(function (Assert $reload) use (&$stats) {
                    $stats = $reload->toArray()['props']['stats'];
                });
        });

    return $stats;
}

test('the dashboard sums only the cares of the company in the period', function () {
    $ana = dashboardEmployee($this->company, 'Ana', 1, 'Bodega');
    $luis = dashboardEmployee($this->company, 'Luis', 2);
    dashboardCare($ana, '2026-10-01', $this->flu, units: 4);
    dashboardCare($ana, '2026-11-15', $this->cut, 'work_accident', 'medical_rest', 3);
    $this->kit->update(['medication' => 'Acetaminofén']);
    dashboardCare($luis, '2026-11-30', $this->flu, disposition: 'referred', units: 2);
    // Outside the period, and of another company.
    dashboardCare($ana, '2026-09-30', $this->cut, units: 1);
    dashboardCare($ana, '2026-12-01', $this->cut);
    dashboardCare(dashboardEmployee(createRoleCompany('Zeta'), 'Eva', 3), '2026-11-01', $this->cut);

    $stats = dispensaryStats(['from' => '2026-10-01', 'to' => '2026-11-30']);

    expect($stats['summary'])->toBe([
        'cares' => 3, 'employees_seen' => 2, 'employees_total' => 2,
        'work_accidents' => 1, 'medical_rests' => 1, 'referrals' => 1,
    ])
        ->and($stats['trend'])->toBe(['granularity' => 'month', 'buckets' => [
            ['from' => '2026-10-01', 'to' => '2026-10-31', 'cares' => 1],
            ['from' => '2026-11-01', 'to' => '2026-11-30', 'cares' => 2],
        ]])
        ->and(array_column($stats['types'], 'cares', 'value'))->toBe(['morbidity' => 2, 'follow_up' => 0, 'emergency' => 0, 'work_accident' => 1, 'other' => 0])
        ->and(array_column($stats['dispositions'], 'cares', 'value'))->toBe(['return_to_work' => 1, 'return_with_restrictions' => 0, 'medical_rest' => 1, 'referred' => 1])
        ->and($stats['diagnoses'])->toBe([
            ['code' => 'J11.1', 'description' => 'Influenza', 'cares' => 2, 'employees' => 2],
            ['code' => 'S61.0', 'description' => 'Herida de dedo(s) de la mano', 'cares' => 1, 'employees' => 1],
        ])
        ->and($stats['workspaces'])->toBe([
            ['name' => 'Bodega', 'cares' => 2, 'employees' => 1],
            ['name' => 'Sin área', 'cares' => 1, 'employees' => 1],
        ])
        ->and($stats['medications'])->toBe([['name' => 'Acetaminofén 500 mg', 'unit' => 'Tableta', 'cares' => 3, 'quantity' => 9]])
        ->and(array_column($stats['employees'], 'cares', 'key'))->toBe([$ana->key => 2, $luis->key => 1]);
});

test('without a valid period the dashboard shows the current year', function (array $query) {
    dashboardCare(dashboardEmployee($this->company, 'Ana', 1), '2026-01-01', $this->flu);
    $stats = dispensaryStats($query);

    expect($stats['summary']['cares'])->toBe(1)
        ->and($stats['trend']['buckets'][0]['from'])->toBe('2026-01-01')
        ->and(end($stats['trend']['buckets'])['to'])->toBe('2026-12-23');
})->with([
    'none' => [[]],
    'not dates' => [['from' => 'ayer', 'to' => '2026-13-40']],
    'reversed' => [['from' => '2026-12-01', 'to' => '2026-11-01']],
]);

test('a company without cares gets an empty dashboard', function () {
    expect(dispensaryStats()['summary'])->toBe([
        'cares' => 0, 'employees_seen' => 0, 'employees_total' => 0,
        'work_accidents' => 0, 'medical_rests' => 0, 'referrals' => 0,
    ]);
});

test('the period is split by its length, without gaps', function (string $from, string $to, string $granularity, int $count) {
    ['granularity' => $actual, 'buckets' => $buckets] = PeriodBuckets::split(CarbonImmutable::parse($from), CarbonImmutable::parse($to));

    expect($actual)->toBe($granularity)
        ->and($buckets)->toHaveCount($count)
        ->and($buckets[0]['from'])->toBe($from)
        ->and($buckets[$count - 1]['to'])->toBe($to);

    foreach (array_slice($buckets, 1) as $index => $bucket) {
        expect(CarbonImmutable::parse($buckets[$index]['to'])->addDay()->toDateString())->toBe($bucket['from']);
    }
})->with([
    'one day' => ['2026-12-23', '2026-12-23', 'day', 1],
    '31 days' => ['2026-12-01', '2026-12-31', 'day', 31],
    '32 days' => ['2026-11-30', '2026-12-31', 'month', 2],
    'three years' => ['2024-02-10', '2026-12-31', 'quarter', 12],
    'ten years' => ['2017-06-01', '2026-12-23', 'year', 10],
]);

test('only the medical role opens the dashboard', function (string $role) {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, $role);

    $this->actingAs($user)->get(route('dispensary.dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('dispensary.dashboard.pdf'))->assertForbidden();
})->with(['manager', 'monitor']);

test('the dashboard of the period is downloaded as a PDF', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, 'medical');
    dashboardCare(dashboardEmployee($this->company, 'Ana', 1), '2026-10-01', $this->flu, units: 4);

    $response = $this->actingAs($user)
        ->get(route('dispensary.dashboard.pdf', ['from' => '2026-10-01', 'to' => '2026-10-31']))
        ->assertOk()
        ->assertDownload('dispensario-acme-2026-10-01-2026-10-31.pdf')
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->streamedContent())->toStartWith('%PDF');
});

test('the PDF shows the totals and never the employees', function (bool $withCares) {
    if ($withCares) {
        dashboardCare(dashboardEmployee($this->company, 'Zenaida', 1, 'Bodega'), '2026-10-01', $this->flu, disposition: 'referred', units: 4);
    }

    [$from, $to] = [CarbonImmutable::parse('2026-10-01'), CarbonImmutable::parse('2026-12-31')];
    $view = $this->view('documents.dispensary-dashboard', [
        'company' => $this->company,
        'period' => ['from' => $from, 'to' => $to],
        'stats' => app(DispensaryDashboardService::class)->build($this->company, $from, $to),
        'issuedBy' => 'Médico',
        'issuedAt' => now(),
    ])->assertSee('Acme')->assertSee('01/10/2026 a 31/12/2026')->assertDontSee('Zenaida')->assertDontSee(validIdCard(1));

    $withCares
        ? $view->assertSee('Influenza')->assertSee('Bodega')->assertSee('Paracetamol 500 mg')->assertSee('100,0 %')
        : $view->assertSee('Sin atenciones en el periodo.')->assertSee('Sin medicamentos entregados en el periodo.');
})->with(['with cares' => [true], 'without cares' => [false]]);

test('the seeder writes past cares that match the kardex, and does not repeat', function () {
    $company = createRoleCompany('Demo');
    collect(range(1, 5))->each(fn (int $sequence) => dashboardEmployee($company, "Empleado {$sequence}", $sequence));
    $this->seed([MedicalKitSeeder::class, DispensaryCareSeeder::class]);
    $cares = DispensaryCare::all();
    $this->seed(DispensaryCareSeeder::class);

    expect($cares)->toHaveCount(20)
        ->and(DispensaryCare::count())->toBe(20)
        ->and($cares->max(fn (DispensaryCare $care) => $care->date->toDateString()))->toBeLessThanOrEqual(today()->toDateString());

    $handedOut = $cares->flatMap(fn (DispensaryCare $care) => $care->medications ?? [])->groupBy('medical_kit_id');
    expect($handedOut)->not->toBeEmpty();

    MedicalKit::where('company_id', $company->id)->get()->each(function (MedicalKit $kit) use ($handedOut) {
        $movements = $kit->movements()->orderBy('id')->get();
        $ofCares = $movements->filter(fn ($movement) => str_starts_with((string) $movement->notes, 'Atención'));

        expect((int) $movements->sum('quantity'))->toBe($kit->stock)
            ->and(-(int) $ofCares->sum('quantity'))->toBe((int) ($handedOut->get($kit->id)?->sum('quantity') ?? 0))
            ->and($movements->pluck('created_at')->map->timestamp->all())->toBe($movements->pluck('created_at')->map->timestamp->sort()->values()->all());
    });
});
