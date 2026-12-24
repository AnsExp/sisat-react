<?php

use App\Enums\AbsenceCause;
use App\Enums\AccidentClosureReason;
use App\Enums\RiskLevel;
use App\Models\Absence;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Document;
use App\Models\DocumentRelationship;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\Position;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use App\Models\VulnerabilityGroup;
use App\Models\Workspace;
use App\Modules\ActivityCalculator;
use App\Modules\ModuleChecker;
use App\Support\AccidentClosure;
use App\Support\AccidentNotice;
use Database\Seeders\SisatResultSeeder;
use Database\Seeders\SisatSeeder;
use Database\Seeders\TrainingSeeder;
use Database\Seeders\VulnerabilityGroupSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A high risk company with 200 employees, so every SISAT activity applies,
 * with some work accidents and a pregnant employee.
 */
function createPresentationCompany(): Company
{
    $ciiu = CIIU::forceCreate(['code' => 'C2410', 'description' => 'Siderurgia', 'level' => RiskLevel::HIGH]);
    $company = Company::forceCreate(['name' => 'Acería Andina', 'slug' => 'aceria-andina', 'ruc' => '1790000000001', 'ciiu_id' => $ciiu->id]);
    $operations = Workspace::forceCreate(['name' => 'Operaciones y Logística', 'company_id' => $company->id]);
    $administration = Workspace::forceCreate(['name' => 'Administración y Finanzas', 'company_id' => $company->id]);
    $positions = [
        Position::forceCreate(['name' => 'Supervisor de Planta', 'workspace_id' => $operations->id]),
        Position::forceCreate(['name' => 'Contador General', 'workspace_id' => $administration->id]),
    ];

    foreach (range(1, 200) as $number) {
        $position = $positions[$number % 2];
        Employee::forceCreate([
            'key' => "E{$number}",
            'first_name' => 'Trabajador',
            'last_name' => "Número {$number}",
            'id_card' => sprintf('%010d', $number),
            'birthday' => '1990-01-01',
            'hired_at' => '2020-01-01',
            'gender' => $number % 3 === 0 ? 'female' : 'male',
            'company_id' => $company->id,
            'workspace_id' => $position->workspace_id,
            'position_id' => $position->id,
        ]);
    }

    foreach (Employee::take(3)->get() as $employee) {
        Absence::forceCreate([
            'employee_id' => $employee->id,
            'starts_on' => now()->subMonths(3)->toDateString(),
            'ends_on' => now()->subMonths(3)->addDays(19)->toDateString(),
            'cause' => AbsenceCause::WORK_ACCIDENT,
        ]);
    }

    EmployeeVulnerability::create([
        'employee_id' => Employee::where('gender', 'female')->value('id'),
        'vulnerability_group_id' => VulnerabilityGroup::where('slug', 'embarazo-lactancia')->value('id'),
        'valid_from' => now()->subMonths(2)->toDateString(),
        'valid_to' => now()->addMonths(7)->toDateString(),
    ]);

    return $company;
}

beforeEach(function () {
    ActivityCalculator::flush();
    ModuleChecker::flush();
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->seed([VulnerabilityGroupSeeder::class, SisatSeeder::class]);
    $this->company = createPresentationCompany();
});

test('every activity of the company gets presentation results that its page can show', function () {
    $this->seed([SisatResultSeeder::class, TrainingSeeder::class]);
    ActivityCalculator::flush();
    ModuleChecker::flush();

    $modules = SisatModule::with('activities')->get();
    $diagnoses = ['general-diagnosis', 'physical-diagnosis', 'mental-diagnosis'];
    // Activities with their own table instead of sisat_results.
    $ownTables = ['health-safety-training' => fn () => $this->company->trainings()->exists()];

    foreach ($modules->flatMap->activities as $activity) {
        if (isset($ownTables[$activity->slug])) {
            expect($ownTables[$activity->slug]())->toBeTrue("{$activity->slug} has no results");
        } elseif (! in_array($activity->slug, $diagnoses, true)) {
            expect($activity->results()->where('company_id', $this->company->id)->exists())->toBeTrue("{$activity->slug} has no results");
        }

        expect(ActivityCalculator::calculate($this->company, $activity))->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(1);

        $this->get(route('sisat.activity', [$activity->module, $activity]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->etc()));
    }

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->has('compliance')->etc()));
});

test('the seeded documents share one stored file per company', function () {
    $this->seed(SisatResultSeeder::class);

    $documents = Document::all();

    expect($documents)->not->toBeEmpty()
        ->and(DocumentRelationship::where('documentable_type', (new SisatResult)->getMorphClass())->exists())->toBeTrue();

    expect(Storage::disk('local')->allFiles())->toHaveCount($documents->pluck('company_id')->unique()->count());

    foreach ($documents->unique('company_id') as $document) {
        expect(read_document($document)['content'])->toStartWith('%PDF-');
    }
});

test('the seeded accident cases closed early have a valid closure', function () {
    $this->seed(SisatResultSeeder::class);

    $cases = SisatActivity::firstWhere('slug', 'accident-investigation-procedure')
        ->results()
        ->where('company_id', $this->company->id)
        ->get();

    expect($cases)->not->toBeEmpty();

    foreach ($cases->filter(fn (SisatResult $case) => isset($case->data['closure'])) as $case) {
        $closure = new AccidentClosure($case);

        expect($closure->reason())->not->toBeNull()
            ->and($closure->reachedLastStage())->toBeFalse()
            ->and($case->data['closure']['date'])->toBeGreaterThanOrEqual($case->data['date'])
            ->and($case->data['closure']['date'])->toBeLessThanOrEqual(today()->toDateString());

        if ($closure->reason() === AccidentClosureReason::IESS_QUALIFIED) {
            expect((new AccidentNotice($case))->presentedOn())->not->toBeNull();
        }
    }
});
