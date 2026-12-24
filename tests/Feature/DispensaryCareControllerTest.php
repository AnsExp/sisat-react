<?php

use App\Http\Services\DispensaryCareService;
use App\Http\Services\MedicalKitService;
use App\Models\AuditLog;
use App\Models\Cie;
use App\Models\Company;
use App\Models\DispensaryCare;
use App\Models\Employee;
use App\Models\MedicalKit;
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

function createCareKit(string $medication = 'Paracetamol', int $stock = 10, ?Company $company = null): MedicalKit
{
    return app(MedicalKitService::class)->store($company ?? test()->company, [
        'medication' => $medication, 'presentation' => '500 mg', 'unit' => 'Tableta', 'min_stock' => 2,
    ], $stock, null);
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

test('the medications handed out leave the stock and are copied to the care with the instructions', function () {
    $kit = createCareKit();
    $user = careUser();

    $this->actingAs($user)
        ->post(route('dispensary.store', $this->ana->key), carePayload([
            'instructions' => 'Una tableta cada 8 horas',
            'medications' => [['medical_kit_id' => (string) $kit->id, 'quantity' => '3', 'medication' => 'Otro nombre']],
        ]))
        ->assertSessionHasNoErrors();

    $care = DispensaryCare::sole();
    $copy = ['medical_kit_id' => $kit->id, 'medication' => 'Paracetamol', 'presentation' => '500 mg', 'unit' => 'Tableta', 'quantity' => 3];
    $movement = $kit->movements()->latest('id')->first();

    expect($care->instructions)->toBe('Una tableta cada 8 horas')
        ->and($care->medications)->toBe([$copy])
        ->and($kit->fresh()->stock)->toBe(7)
        ->and($movement->type->value)->toBe('discharge')
        ->and($movement->quantity)->toBe(-3)
        ->and($movement->user_id)->toBe($user->id)
        ->and($movement->notes)->toBe("Atención del dispensario #{$care->id}");

    // The care keeps its version when the medication changes, even if it is edited.
    $kit->update(['medication' => 'Acetaminofén']);
    $this->put(route('dispensary.update', $care), carePayload(['medications' => [['medical_kit_id' => $kit->id, 'quantity' => 3]]]))
        ->assertSessionHasNoErrors();

    expect($care->fresh()->medications)->toBe([$copy])
        ->and($kit->fresh()->stock)->toBe(7)
        ->and($kit->movements()->count())->toBe(2);
});

test('without enough stock of one medication nothing is saved', function () {
    $enough = createCareKit();
    $scarce = createCareKit('Ibuprofeno', 1);

    $this->actingAs(careUser())
        ->post(route('dispensary.store', $this->ana->key), carePayload(['medications' => [
            ['medical_kit_id' => $enough->id, 'quantity' => 2],
            ['medical_kit_id' => $scarce->id, 'quantity' => 2],
        ]]))
        ->assertSessionHasErrors('medications.1.quantity');

    expect(DispensaryCare::count())->toBe(0)
        ->and(VitalSign::count())->toBe(0)
        ->and($enough->fresh()->stock)->toBe(10)
        ->and($scarce->fresh()->stock)->toBe(1);
});

test('editing a care moves only the difference and deleting it gives everything back', function () {
    [$more, $less, $removed] = [createCareKit('A'), createCareKit('B'), createCareKit('C')];
    $items = fn (array $quantities) => collect($quantities)
        ->map(fn (int $quantity, int $id) => ['medical_kit_id' => $id, 'quantity' => $quantity])->values()->all();
    $stocks = fn () => [$more->fresh()->stock, $less->fresh()->stock, $removed->fresh()->stock];
    $this->actingAs(careUser());

    $this->post(route('dispensary.store', $this->ana->key), carePayload(['medications' => $items([$more->id => 2, $less->id => 5, $removed->id => 1])]));
    $care = DispensaryCare::sole();
    expect($stocks())->toBe([8, 5, 9]);

    $this->put(route('dispensary.update', $care), carePayload(['medications' => $items([$more->id => 10, $less->id => 1])]))
        ->assertSessionHasNoErrors();
    expect($stocks())->toBe([0, 9, 10])
        ->and($removed->movements()->latest('id')->first()->type->value)->toBe('adjustment');

    $this->delete(route('dispensary.destroy', $care));
    expect($stocks())->toBe([10, 10, 10])
        ->and((int) $more->movements()->sum('quantity'))->toBe(10);
});

test('wrong medications are rejected', function (Closure $medications, string $error) {
    $this->actingAs(careUser())
        ->post(route('dispensary.store', $this->ana->key), carePayload(['medications' => $medications()]))
        ->assertSessionHasErrors($error);

    expect(DispensaryCare::count())->toBe(0);
})->with([
    'of another company' => [fn () => [['medical_kit_id' => createCareKit(company: test()->other)->id, 'quantity' => 1]], 'medications.0.medical_kit_id'],
    'repeated' => [function () {
        $id = createCareKit()->id;

        return [['medical_kit_id' => $id, 'quantity' => 1], ['medical_kit_id' => $id, 'quantity' => 1]];
    }, 'medications.0.medical_kit_id'],
    'without quantity' => [fn () => [['medical_kit_id' => createCareKit()->id, 'quantity' => '']], 'medications.0.quantity'],
    'zero' => [fn () => [['medical_kit_id' => createCareKit()->id, 'quantity' => 0]], 'medications.0.quantity'],
]);

test('the form offers only the medications of the company', function () {
    $kit = createCareKit();
    createCareKit('Ajeno', company: $this->other);

    $this->actingAs(careUser())->get(route('dispensary.index'))
        ->assertInertia(fn (Assert $page) => $page->has('kits', 1)->where('kits.0.id', $kit->id)->where('kits.0.stock', 10));
});
