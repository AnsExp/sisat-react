<?php

use App\Enums\MedicalKitMovementType;
use App\Http\Services\MedicalKitService;
use App\Models\Company;
use App\Models\MedicalKit;
use App\Models\MedicalKitMovement;
use App\Models\User;
use Database\Seeders\MedicalKitSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
    $this->other = createRoleCompany('Zeta');
});

function kitUser(string $role = 'medical'): User
{
    $user = User::factory()->create();
    assignCompanyRole($user, test()->company, $role);

    return $user;
}

function createKit(int $stock = 10, string $medication = 'Paracetamol', ?Company $company = null, int $minStock = 5): MedicalKit
{
    return app(MedicalKitService::class)->store($company ?? test()->company, [
        'medication' => $medication, 'presentation' => '500 mg', 'unit' => 'Tableta', 'min_stock' => $minStock,
    ], $stock, null);
}

test('registering a medication creates its kit and the initial stock as an income', function () {
    $user = kitUser();

    $this->actingAs($user)
        ->post(route('medical-kits.store'), ['medication' => '  Paracetamol ', 'presentation' => '50 mg', 'unit' => 'Tableta', 'min_stock' => 5, 'stock' => 20])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $kit = MedicalKit::sole();
    expect($kit->only(['company_id', 'medication', 'presentation', 'unit', 'min_stock', 'stock']))
        ->toBe(['company_id' => $this->company->id, 'medication' => 'Paracetamol', 'presentation' => '50 mg', 'unit' => 'Tableta', 'min_stock' => 5, 'stock' => 20]);

    $movement = $kit->movements()->sole();
    expect($movement->type)->toBe(MedicalKitMovementType::INCOME)
        ->and($movement->only(['quantity', 'balance', 'user_id']))->toBe(['quantity' => 20, 'balance' => 20, 'user_id' => $user->id]);
});

test('a medication without initial stock starts empty and without movements', function () {
    $this->actingAs(kitUser())
        ->post(route('medical-kits.store'), ['medication' => 'Ibuprofeno', 'presentation' => '400 mg', 'unit' => 'Tableta', 'min_stock' => 5])
        ->assertSessionHasNoErrors();

    expect(MedicalKit::sole()->stock)->toBe(0)
        ->and(MedicalKitMovement::count())->toBe(0);
});

test('the same medication can have several presentations but not be repeated in the company', function () {
    $user = kitUser();
    createKit();
    createKit(company: $this->other, medication: 'Ibuprofeno');
    $data = ['medication' => 'PARACETAMOL', 'presentation' => '500 MG', 'unit' => 'tableta', 'min_stock' => 5];

    $this->actingAs($user)->post(route('medical-kits.store'), $data)->assertSessionHasErrors('medication');
    $this->actingAs($user)->post(route('medical-kits.store'), [...$data, 'presentation' => '20 mg'])->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('medical-kits.store'), [...$data, 'medication' => 'Ibuprofeno'])->assertSessionHasNoErrors();

    expect($this->company->medicalKits()->count())->toBe(3);
});

test('incomes, discharges and adjustments change the stock and leave their balance', function () {
    $user = kitUser();
    $kit = createKit(10);
    $url = route('medical-kits.movements.store', $kit);

    $this->actingAs($user)->post($url, ['type' => 'income', 'quantity' => 5])->assertSessionHasNoErrors();
    $this->actingAs($user)->post($url, ['type' => 'discharge', 'quantity' => 3, 'notes' => 'Caducado'])->assertSessionHasNoErrors();
    $this->actingAs($user)->post($url, ['type' => 'adjustment', 'quantity' => 8, 'notes' => 'Error de conteo'])->assertSessionHasNoErrors();
    $this->actingAs($user)->post($url, ['type' => 'adjustment', 'quantity' => 9, 'notes' => 'Apareció uno'])->assertSessionHasNoErrors();

    expect($kit->movements()->orderBy('id')->get()->map(fn ($movement) => [$movement->type->value, $movement->quantity, $movement->balance])->all())->toBe([
        ['income', 10, 10],
        ['income', 5, 15],
        ['discharge', -3, 12],
        ['adjustment', -4, 8],
        ['adjustment', 1, 9],
    ])->and($kit->fresh()->stock)->toBe(9);
});

test('a movement that makes no sense is rejected and changes nothing', function (array $data, string $error) {
    $kit = createKit(10);

    $this->actingAs(kitUser())->post(route('medical-kits.movements.store', $kit), $data)->assertSessionHasErrors($error);

    expect($kit->fresh()->stock)->toBe(10)->and($kit->movements()->count())->toBe(1);
})->with([
    'more than there is' => [['type' => 'discharge', 'quantity' => 11, 'notes' => 'Entrega'], 'quantity'],
    'nothing comes in' => [['type' => 'income', 'quantity' => 0], 'quantity'],
    'negative' => [['type' => 'income', 'quantity' => -5], 'quantity'],
    'adjustment to the same stock' => [['type' => 'adjustment', 'quantity' => 10, 'notes' => 'Conteo'], 'quantity'],
    'discharge without reason' => [['type' => 'discharge', 'quantity' => 1], 'notes'],
    'adjustment without reason' => [['type' => 'adjustment', 'quantity' => 1], 'notes'],
    'unknown type' => [['type' => 'gift', 'quantity' => 1, 'notes' => 'x'], 'type'],
]);

test('editing a medication does not touch its stock', function () {
    $kit = createKit(10);

    $this->actingAs(kitUser())
        ->put(route('medical-kits.update', $kit), ['medication' => 'Paracetamol', 'presentation' => '1 g', 'unit' => 'Tableta', 'min_stock' => 7, 'stock' => 999])
        ->assertSessionHasNoErrors();

    expect($kit->fresh()->only(['presentation', 'min_stock', 'stock']))->toBe(['presentation' => '1 g', 'min_stock' => 7, 'stock' => 10]);
});

test('the list shows only the medications of the company, with its filters', function () {
    createKit(10);
    createKit(5, 'Ibuprofeno');
    createKit(0, 'Ajeno', $this->other);
    $user = kitUser();
    $names = fn (array $expected) => fn ($kits) => collect($kits)->pluck('medication')->all() === $expected;

    $this->actingAs($user)->get(route('medical-kits.index'))
        ->assertInertia(fn (Assert $page) => $page->component('medical-kits/index')
            ->where('lowStockCount', 1)
            ->where('kits.data', $names(['Ibuprofeno', 'Paracetamol'])));
    $this->actingAs($user)->get(route('medical-kits.index', ['search' => 'parace']))
        ->assertInertia(fn (Assert $page) => $page->where('kits.data', $names(['Paracetamol'])));
    $this->actingAs($user)->get(route('medical-kits.index', ['low_stock' => 1]))
        ->assertInertia(fn (Assert $page) => $page->where('kits.data', $names(['Ibuprofeno'])));
});

test('the kardex shows the latest movement first', function () {
    $kit = createKit(10);
    app(MedicalKitService::class)->discharge($kit, 4, 'Entrega', null);

    $this->actingAs(kitUser())->get(route('medical-kits.show', $kit))
        ->assertInertia(fn (Assert $page) => $page->component('medical-kits/show')
            ->where('kit.stock', 6)
            ->where('movements.data.0.quantity', -4)
            ->where('movements.data.0.balance', 6)
            ->where('movements.data.1.quantity', 10));
});

test('a medication of another company does not exist', function () {
    $kit = createKit(10, company: $this->other);
    $user = kitUser();

    $this->actingAs($user)->get(route('medical-kits.show', $kit))->assertNotFound();
    $this->actingAs($user)->put(route('medical-kits.update', $kit), ['medication' => 'X', 'presentation' => 'X', 'unit' => 'X', 'min_stock' => 1])->assertNotFound();
    $this->actingAs($user)->post(route('medical-kits.movements.store', $kit), ['type' => 'income', 'quantity' => 5])->assertNotFound();

    expect($kit->fresh()->stock)->toBe(10);
});

test('the manager only reads and the monitor has no access', function () {
    $kit = createKit(10);
    $manager = kitUser('manager');
    $monitor = kitUser('monitor');

    $this->actingAs($manager)->get(route('medical-kits.index'))->assertOk();
    $this->actingAs($manager)->get(route('medical-kits.show', $kit))->assertOk();
    $this->actingAs($manager)->post(route('medical-kits.store'), [])->assertForbidden();
    $this->actingAs($manager)->put(route('medical-kits.update', $kit), [])->assertForbidden();
    $this->actingAs($manager)->post(route('medical-kits.movements.store', $kit), [])->assertForbidden();
    $this->actingAs($monitor)->get(route('medical-kits.index'))->assertForbidden();
});

test('the seeder leaves every stock equal to the sum of its movements and does not repeat', function () {
    $this->seed(MedicalKitSeeder::class);
    $count = MedicalKit::count();
    $this->seed(MedicalKitSeeder::class);

    expect($count)->toBeGreaterThan(0)->and(MedicalKit::count())->toBe($count);

    MedicalKit::all()->each(fn (MedicalKit $kit) => expect((int) $kit->movements()->sum('quantity'))->toBe($kit->stock));
});
