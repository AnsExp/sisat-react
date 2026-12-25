<?php

use App\Enums\WorkStaff;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use App\Modules\ActivityCalculator;
use App\Modules\ModuleChecker;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SisatSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    ModuleChecker::flush();
    ActivityCalculator::flush();
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
    $this->module = SisatModule::forceCreate(['name' => 'Accidentes de trabajo', 'slug' => 'workplace-accidents']);
});

/**
 * Signs in with the role in the company of the test, or as super admin.
 */
function actingAsStaff(string $role): User
{
    $user = $role === 'super admin' ? User::factory()->superAdmin()->create() : User::factory()->create();

    if ($role !== 'super admin') {
        assignCompanyRole($user, test()->company, $role);
    }

    test()->actingAs($user)->withSession(['current_company_id' => test()->company->id]);

    return $user;
}

/**
 * An activity with a page, that applies to every company.
 */
function staffActivity(WorkStaff $responsable, ?WorkStaff $support): SisatActivity
{
    return SisatActivity::forceCreate([
        'name' => 'Investigación de accidentes',
        'slug' => 'accident-investigation-procedure',
        'sisat_module_id' => test()->module->id,
        'responsable' => $responsable,
        'support' => $support,
        'rules' => [['workers_min' => 0, 'workers_max' => null, 'levels' => ['low', 'medium', 'high']]],
    ]);
}

dataset('access', [
    'medical in charge' => ['medical', WorkStaff::PROFESSIONAL_MEDICAL, null, 'record'],
    'medical as support' => ['medical', WorkStaff::SECURITY_MONITOR, WorkStaff::PROFESSIONAL_MEDICAL, 'view'],
    'medical outside' => ['medical', WorkStaff::SECURITY_MONITOR, null, 'locked'],
    'monitor in charge' => ['monitor', WorkStaff::SECURITY_MONITOR, null, 'record'],
    'monitor as support' => ['monitor', WorkStaff::PROFESSIONAL_MEDICAL, WorkStaff::SECURITY_MONITOR, 'view'],
    'monitor outside' => ['monitor', WorkStaff::PROFESSIONAL_MEDICAL, null, 'locked'],
    'manager' => ['manager', WorkStaff::PROFESSIONAL_MEDICAL, null, 'view'],
    'super admin' => ['super admin', WorkStaff::PROFESSIONAL_MEDICAL, null, 'record'],
]);

test('the staff opens the activities it is in charge of or supports', function (string $role, WorkStaff $responsable, ?WorkStaff $support, string $access) {
    $user = actingAsStaff($role);
    $activity = staffActivity($responsable, $support);

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertStatus($access === 'locked' ? 403 : 200);

    expect($activity->recordableBy($user))->toBe($access === 'record')
        ->and(SisatActivity::query()->lockedFor($user)->exists())->toBe($access === 'locked');
})->with('access');

test('only the staff in charge of the activity records its results', function (string $role, WorkStaff $responsable, ?WorkStaff $support, string $access) {
    actingAsStaff($role);
    $activity = staffActivity($responsable, $support);

    $response = $this->post(route('sisat.result', [$this->module, $activity]), []);

    $access === 'record' ? $response->assertSessionHasErrors() : $response->assertForbidden();
    expect(SisatResult::count())->toBe(0);
})->with('access');

test('the sisat page says what the user can do in each activity', function (string $role, WorkStaff $responsable, ?WorkStaff $support, string $access) {
    actingAsStaff($role);
    staffActivity($responsable, $support);
    staffEmployee($this->company);

    $this->get(route('sisat.show'))->assertInertia(fn (Assert $page) => $page
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('compliance.modules.0.activities.0.access', $access)));
})->with('access');

test('the quick search leaves out the locked activities', function (string $role, WorkStaff $responsable, ?WorkStaff $support, string $access) {
    actingAsStaff($role);
    staffActivity($responsable, $support);

    $this->getJson(route('quick-search', ['q' => 'investigacion']))
        ->assertOk()
        ->assertJsonCount($access === 'locked' ? 0 : 1, 'activities');
})->with('access');

test('the evidence of a locked activity is not downloaded', function (string $role, WorkStaff $responsable, ?WorkStaff $support, string $access) {
    actingAsStaff($role);
    $result = SisatResult::forceCreate([
        'company_id' => $this->company->id,
        'sisat_activity_id' => staffActivity($responsable, $support)->id,
        'data' => [],
    ]);
    $document = put_document('%PDF evidencia', 'evidencia.pdf', $this->company);
    $result->documents()->attach($document);

    $this->get(route('document', $document))->assertStatus($access === 'locked' ? 404 : 200);
})->with('access');

test('the dashboard does not send the locked activities as pending', function (string $role, int $pending) {
    actingAsStaff($role);
    staffActivity(WorkStaff::PROFESSIONAL_MEDICAL, null);
    staffEmployee($this->company);
    // Without cases the accidents count as done: any other activity is pending.
    SisatActivity::query()->update(['slug' => 'health-care-records']);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('stats.attention.pending_activities_total', $pending)));
})->with([
    'medical' => ['medical', 1],
    'monitor' => ['monitor', 0],
]);

function staffEmployee(Company $company): void
{
    $company->employees()->forceCreate([
        'first_name' => 'Ana',
        'last_name' => 'Pérez',
        'id_card' => '1710034065',
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
    ]);
}

test('the follow-up of the vulnerable groups is locked for the monitor', function () {
    $this->seed(SisatSeeder::class);
    $activity = SisatActivity::findBySlug('vulnerable-groups-followup');

    // The request sets the company the permissions are read from.
    $monitor = actingAsStaff('monitor');
    $this->get(route('sisat.activity', [$activity->module, $activity]))->assertForbidden();
    expect($activity->viewableBy($monitor))->toBeFalse();

    $medical = actingAsStaff('medical');
    $this->get(route('sisat.activity', [$activity->module, $activity]))->assertOk();
    expect($activity->recordableBy($medical))->toBeTrue();
});
