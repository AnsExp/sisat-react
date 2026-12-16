<?php

use App\Enums\RiskLevel;
use App\Http\Services\FemoService;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use Database\Seeders\FemoSeeder;
use Illuminate\Support\Facades\Storage;

/**
 * A company with the given number of employees.
 */
function createFemoSeederCompany(int $employees): Company
{
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $company = Company::forceCreate(['name' => 'Alfa', 'slug' => 'alfa', 'ruc' => '0990000000001', 'ciiu_id' => $ciiu->id]);

    foreach (range(1, $employees) as $number) {
        Employee::forceCreate([
            'key' => Employee::generateKey(),
            'first_name' => 'Trabajador',
            'last_name' => (string) $number,
            'id_card' => sprintf('09%08d', $number),
            'birthday' => '1990-01-01',
            'hired_at' => '2020-01-01',
            'company_id' => $company->id,
        ]);
    }

    return $company;
}

test('the seeder leaves employees pending, expiring and up to date with the aptitude of their last evaluation', function () {
    Storage::fake('local');
    $this->travelTo('2026-12-16 12:00');
    $company = createFemoSeederCompany(60);

    $this->seed(FemoSeeder::class);

    $validSince = Employee::femoValidSince();
    $pending = $company->employees()->femoPending()->count();
    $current = $company->employees()->femoEvaluatedAfter($validSince)->count();
    $upToDate = $company->employees()->femoEvaluatedAfter($validSince->copy()->addMonths(2))->count();

    expect($pending)->toBeGreaterThan(0)
        ->and($current - $upToDate)->toBeGreaterThan(0)
        ->and($upToDate)->toBeGreaterThan(0)
        ->and($company->employees()->whereDoesntHave('documents')->count())->toBeGreaterThan(0);

    $evaluations = Document::query()->where('key', FemoService::EVALUATION_KEY)->with('documentable')->get();

    expect($evaluations)->not->toBeEmpty();

    foreach ($evaluations as $evaluation) {
        $certificate = $evaluation->documentable->documents()->where('key', FemoService::CERTIFICATE_KEY)->sole();

        expect($evaluation->documentable->work_aptitude->value)->toBe($evaluation->snapshot['aptitude'])
            ->and($evaluation->created_at->lessThan(now()))->toBeTrue()
            ->and($certificate->created_at->equalTo($evaluation->created_at))->toBeTrue()
            ->and(Storage::disk('local')->get($evaluation->filepath))->toStartWith('%PDF')
            ->and(Storage::disk('local')->get($certificate->filepath))->toStartWith('%PDF');
    }
});

test('running the seeder again does not repeat the evaluations', function () {
    Storage::fake('local');
    $this->travelTo('2026-12-16 12:00');
    createFemoSeederCompany(20);

    $this->seed(FemoSeeder::class);
    $first = Document::query()->orderBy('id')->get(['documentable_id', 'key', 'created_at'])->toArray();

    $this->seed(FemoSeeder::class);

    expect(Document::query()->orderBy('id')->get(['documentable_id', 'key', 'created_at'])->toArray())->toBe($first);
});
