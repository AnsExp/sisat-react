<?php

use App\Http\Services\DispensaryCareService;
use App\Models\AuditLog;
use App\Models\Cie;
use App\Models\Company;
use App\Models\DispensaryCare;
use App\Models\Employee;
use App\Models\User;
use App\Models\VitalSign;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-23 12:00');
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
    $this->other = createRoleCompany('Zeta');
    $this->cie = Cie::create(['code' => 'S61.0', 'description' => 'Herida de dedo(s) de la mano']);
    $this->ana = createCareEmployee($this->company, 'Ana', 1);
});

function careUser(string $role = 'medical'): User
{
    $user = User::factory()->create();
    assignCompanyRole($user, test()->company, $role);

    return $user;
}

function createCareEmployee(Company $company, string $name, int $sequence): Employee
{
    return Employee::forceCreate([
        'key' => Employee::generateKey(), 'first_name' => $name, 'last_name' => 'Pérez', 'id_card' => validIdCard($sequence),
        'birthday' => '1990-01-01', 'hired_at' => '2020-01-01', 'company_id' => $company->id,
    ]);
}

/**
 * @return array<string, mixed>
 */
function careVitalSigns(array $overrides = []): array
{
    return [
        'temperature' => 36.5, 'blood_pressure' => '120/80', 'heart_rate' => 72,
        'respiratory_rate' => 16, 'oxygen_saturation' => 98,
        ...$overrides,
    ];
}

/**
 * @return array<string, mixed>
 */
function carePayload(array $overrides = []): array
{
    return [
        'date' => '2026-12-22',
        'type' => 'work_accident',
        'reason' => 'Corte en el dedo',
        'evaluation_physical' => 'Herida superficial de 1 cm',
        'diagnosis_code' => 'S61.0',
        'disposition' => 'return_to_work',
        'next_date' => null,
        'vital_signs' => careVitalSigns(),
        ...$overrides,
    ];
}

function createCare(Employee $employee, array $overrides = []): DispensaryCare
{
    return app(DispensaryCareService::class)->store($employee, [
        ...collect(carePayload())->except(['diagnosis_code', 'vital_signs'])->all(),
        'cie_id' => test()->cie->id,
        ...$overrides,
    ], careVitalSigns());
}

test('a care is registered with its vital signs', function () {
    $this->actingAs(careUser())
        ->post(route('dispensary.store', $this->ana->key), carePayload([
            'next_date' => '2026-12-28',
            'vital_signs' => ['temperature' => '36.5', 'blood_pressure' => '120/80', 'heart_rate' => '72', 'respiratory_rate' => '16', 'oxygen_saturation' => '98'],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $care = DispensaryCare::sole();
    expect($care->employee_id)->toBe($this->ana->id)
        ->and($care->cie_id)->toBe($this->cie->id)
        ->and($care->next_date->toDateString())->toBe('2026-12-28')
        ->and($care->vitalSigns->employee_id)->toBe($this->ana->id)
        ->and($care->vitalSigns->data)->toEqualCanonicalizing(careVitalSigns());
});

test('wrong data is rejected', function (array $overrides, string $error) {
    $this->actingAs(careUser())
        ->post(route('dispensary.store', $this->ana->key), carePayload($overrides))
        ->assertSessionHasErrors($error);

    expect(DispensaryCare::count())->toBe(0)->and(VitalSign::count())->toBe(0);
})->with([
    'future date' => [['date' => '2026-12-24'], 'date'],
    'control before the care' => [['next_date' => '2026-12-22'], 'next_date'],
    'unknown type' => [['type' => 'nope'], 'type'],
    'unknown disposition' => [['disposition' => 'nope'], 'disposition'],
    'diagnosis out of the catalog' => [['diagnosis_code' => 'XXX'], 'diagnosis_code'],
    'without diagnosis' => [['diagnosis_code' => ''], 'diagnosis_code'],
    'without reason' => [['reason' => ''], 'reason'],
    'without vital signs' => [['vital_signs' => null], 'vital_signs.temperature'],
    'a vital sign missing' => [['vital_signs' => careVitalSigns(['oxygen_saturation' => ''])], 'vital_signs.oxygen_saturation'],
    'impossible temperature' => [['vital_signs' => careVitalSigns(['temperature' => 80])], 'vital_signs.temperature'],
    'blood pressure without format' => [['vital_signs' => careVitalSigns(['blood_pressure' => '120'])], 'vital_signs.blood_pressure'],
]);

test('a care is edited with its vital signs', function () {
    $care = createCare($this->ana);

    $this->actingAs(careUser())
        ->put(route('dispensary.update', $care), carePayload(['disposition' => 'referred', 'vital_signs' => careVitalSigns(['heart_rate' => 90])]))
        ->assertSessionHasNoErrors();

    expect($care->fresh()->disposition->value)->toBe('referred')
        ->and($care->fresh()->vitalSigns->data['heart_rate'])->toBe(90)
        ->and(VitalSign::count())->toBe(1);
});

test('a care is deleted with its vital signs and leaves a trace of who did it', function () {
    $care = createCare($this->ana);
    $user = careUser();

    $this->actingAs($user)->delete(route('dispensary.destroy', $care))->assertRedirect();

    expect(DispensaryCare::count())->toBe(0)
        ->and(VitalSign::count())->toBe(0)
        ->and(AuditLog::where(['table' => 'dispensary_cares', 'action' => 'deleted', 'user_id' => $user->id])->count())->toBe(1);
});

test('the list shows only the cares of the company, the latest first, with its filters', function () {
    $luis = createCareEmployee($this->company, 'Luis', 2);
    $old = createCare($this->ana, ['date' => '2026-11-01', 'type' => 'morbidity']);
    $new = createCare($luis);
    createCare(createCareEmployee($this->other, 'Eva', 3));
    $user = careUser();
    $ids = fn (array $expected) => fn (Assert $page) => $page->component('dispensary/index')
        ->where('cares.data', fn ($cares) => collect($cares)->pluck('id')->all() === $expected);

    $this->actingAs($user)->get(route('dispensary.index'))->assertInertia($ids([$new->id, $old->id]));
    $this->actingAs($user)->get(route('dispensary.index', ['search' => 'luis']))->assertInertia($ids([$new->id]));
    $this->actingAs($user)->get(route('dispensary.index', ['type' => 'morbidity']))->assertInertia($ids([$old->id]));
    $this->actingAs($user)->get(route('dispensary.index', ['from' => '2026-12-01']))->assertInertia($ids([$new->id]));
    $this->actingAs($user)->get(route('dispensary.index', ['to' => '2026-12-01']))->assertInertia($ids([$old->id]));
    $this->actingAs($user)->get(route('dispensary.index', ['type' => 'nope', 'from' => 'nope']))->assertInertia($ids([$new->id, $old->id]));
});

test('the employees and cares of another company do not exist', function () {
    $eva = createCareEmployee($this->other, 'Eva', 3);
    $care = createCare($eva);
    $user = careUser();

    $this->actingAs($user)->post(route('dispensary.store', $eva->key), carePayload())->assertNotFound();
    $this->actingAs($user)->put(route('dispensary.update', $care), carePayload())->assertNotFound();
    $this->actingAs($user)->delete(route('dispensary.destroy', $care))->assertNotFound();

    expect(DispensaryCare::count())->toBe(1);
});

test('only the medical role reaches the cares', function (string $role) {
    $care = createCare($this->ana);
    $user = careUser($role);

    $this->actingAs($user)->get(route('dispensary.index'))->assertForbidden();
    $this->actingAs($user)->post(route('dispensary.store', $this->ana->key), carePayload())->assertForbidden();
    $this->actingAs($user)->put(route('dispensary.update', $care), carePayload())->assertForbidden();
    $this->actingAs($user)->delete(route('dispensary.destroy', $care))->assertForbidden();
})->with(['manager', 'monitor']);
