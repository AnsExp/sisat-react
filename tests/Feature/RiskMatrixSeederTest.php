<?php

use App\Enums\HazardRiskLevel;
use App\Enums\HazardStatus;
use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Hazard;
use App\Models\Position;
use App\Models\RiskMatrix;
use App\Models\Workspace;
use Database\Seeders\RiskMatrixSeeder;

/**
 * A company of the given risk with an area and position of CompanySeeder
 * and some employees in it.
 */
function createSeededRiskCompany(string $slug, RiskLevel $level, int $employees): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => "X-{$level->value}"], ['description' => 'Actividad', 'level' => $level]);
    $company = Company::forceCreate([
        'name' => "Empresa {$slug}",
        'slug' => $slug,
        'ruc' => str_pad((string) crc32($slug), 13, '0', STR_PAD_LEFT),
        'ciiu_id' => $ciiu->id,
    ]);
    $workspace = Workspace::forceCreate(['name' => 'Operaciones y Logística', 'company_id' => $company->id]);
    $position = Position::forceCreate(['name' => 'Supervisor de Planta', 'workspace_id' => $workspace->id]);

    foreach (range(1, $employees) as $number) {
        Employee::forceCreate([
            'key' => Employee::generateKey(),
            'first_name' => 'Trabajador',
            'last_name' => (string) $number,
            'id_card' => sprintf('%s%04d', substr((string) crc32($slug), 0, 6), $number),
            'birthday' => '1990-01-01',
            'hired_at' => '2020-01-01',
            'company_id' => $company->id,
            'workspace_id' => $workspace->id,
            'position_id' => $position->id,
        ]);
    }

    return $company;
}

/**
 * Share of the hazards of the latest version that are important or
 * intolerable.
 */
function highRiskShare(Company $company): float
{
    $hazards = RiskMatrix::latestOf($company)->hazards;

    return $hazards->filter(fn (Hazard $hazard) => in_array($hazard->risk_level, [HazardRiskLevel::IMPORTANT, HazardRiskLevel::INTOLERABLE], true))->count()
        / max(1, $hazards->count());
}

beforeEach(function () {
    $this->emptyCompany = createSeededRiskCompany('pequena', RiskLevel::LOW, 2);
    $this->low = createSeededRiskCompany('oficina', RiskLevel::LOW, 10);
    $this->medium = createSeededRiskCompany('comercio', RiskLevel::MEDIUM, 10);
    $this->high = createSeededRiskCompany('mineria', RiskLevel::HIGH, 10);
});

test('the smallest low risk company is left without a matrix', function () {
    $this->seed(RiskMatrixSeeder::class);

    expect($this->emptyCompany->riskMatrices()->count())->toBe(0)
        ->and($this->low->riskMatrices()->count())->toBe(1);
});

test('medium and high risk companies get a previous version to compare', function () {
    $this->seed(RiskMatrixSeeder::class);

    expect($this->medium->riskMatrices()->orderBy('evaluated_on')->pluck('version')->all())->toBe(['1.0', '2.0'])
        ->and($this->high->riskMatrices()->orderBy('evaluated_on')->pluck('version')->all())->toBe(['1.0', '2.0'])
        ->and(RiskMatrix::latestOf($this->high)->version)->toBe('2.0');
});

test('the heat map follows the risk of the activity', function () {
    $this->seed(RiskMatrixSeeder::class);

    expect(highRiskShare($this->high))->toBeGreaterThan(highRiskShare($this->low))
        ->and(RiskMatrix::latestOf($this->high)->hazards->count())
        ->toBeGreaterThan(RiskMatrix::latestOf($this->low)->hazards->count());
});

test('every hazard is consistent with the INSHT table and its company', function () {
    $this->seed(RiskMatrixSeeder::class);

    $hazards = Hazard::with(['riskMatrix', 'workspace', 'position'])->get();

    expect($hazards)->not->toBeEmpty();

    foreach ($hazards as $hazard) {
        expect($hazard->risk_level)->toBe(HazardRiskLevel::assess($hazard->probability, $hazard->consequence))
            ->and($hazard->exposed_workers)->toBeGreaterThanOrEqual(1)
            ->and($hazard->workspace === null || $hazard->workspace->company_id === $hazard->riskMatrix->company_id)->toBeTrue()
            ->and($hazard->position === null || $hazard->position->workspace_id === $hazard->workspace_id)->toBeTrue()
            ->and($hazard->status === HazardStatus::CONTROLLED || $hazard->target_date !== null)->toBeTrue();
    }

    $supervisor = $hazards->firstWhere('position.name', 'Supervisor de Planta');

    if ($supervisor !== null) {
        expect($supervisor->exposed_workers)->toBe(10);
    }
});

test('running it again adds nothing and gives the same matrices', function () {
    $this->seed(RiskMatrixSeeder::class);
    $first = Hazard::orderBy('id')->get(['risk_factor', 'probability', 'consequence'])->toArray();

    $this->seed(RiskMatrixSeeder::class);

    expect(Hazard::orderBy('id')->get(['risk_factor', 'probability', 'consequence'])->toArray())->toBe($first);

    Hazard::query()->delete();
    RiskMatrix::query()->delete();
    $this->seed(RiskMatrixSeeder::class);

    expect(Hazard::orderBy('id')->get(['risk_factor', 'probability', 'consequence'])->toArray())->toBe($first);
});
