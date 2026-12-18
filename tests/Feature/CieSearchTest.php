<?php

use App\Enums\RiskLevel;
use App\Models\Cie;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\CieSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);

    Cie::create(['code' => 'A00', 'description' => 'Cólera']);
    Cie::create(['code' => 'J06.9', 'description' => 'Infección aguda de las vías respiratorias superiores, no especificada']);
    Cie::create(['code' => 'J02.9', 'description' => 'Faringitis aguda, no especificada']);
    Cie::create(['code' => 'Z10.0', 'description' => 'Examen de salud ocupacional']);
    Cie::create(['code' => 'T67.0', 'description' => 'Golpe de calor e insolación']);
});

test('diagnoses are found by code, with or without the dot', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->getJson(route('cies.search', ['q' => 'j06.9']))
        ->assertOk()
        ->assertExactJson([['code' => 'J06.9', 'description' => 'Infección aguda de las vías respiratorias superiores, no especificada']]);

    $this->getJson(route('cies.search', ['q' => 'J069']))->assertJsonPath('*.code', ['J06.9']);
    $this->getJson(route('cies.search', ['q' => 'j0']))->assertJsonPath('*.code', ['J02.9', 'J06.9']);
});

test('diagnoses are found by every word of the description, ignoring accents and case', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    // "calor e" has the shape of "colera" but is not a match.
    $this->getJson(route('cies.search', ['q' => 'COLERA']))->assertJsonPath('*.code', ['A00']);
    $this->getJson(route('cies.search', ['q' => 'aguda faringitis']))->assertJsonPath('*.code', ['J02.9']);
    $this->getJson(route('cies.search', ['q' => 'infeccion']))->assertJsonPath('*.code', ['J06.9']);
});

test('an empty term finds nothing', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->getJson(route('cies.search', ['q' => '  ']))->assertOk()->assertExactJson([]);
});

test('users who record femo evaluations or absences can search diagnoses', function (string $permission) {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, 'recepcion');
    Role::findByName('recepcion', 'web')->givePermissionTo(Permission::findOrCreate($permission, 'web'));

    $this->actingAs($user)->getJson(route('cies.search', ['q' => 'colera']))->assertOk()->assertJsonCount(1);
})->with(['store.femo', 'store.absences', 'update.absences']);

test('users who cannot record femo evaluations nor absences cannot search diagnoses', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, 'recepcion');
    Role::findByName('recepcion', 'web')->givePermissionTo(Permission::findOrCreate('read.absences', 'web'));
    Permission::findOrCreate('store.femo', 'web');
    Permission::findOrCreate('store.absences', 'web');
    Permission::findOrCreate('update.absences', 'web');

    $this->actingAs($user)->getJson(route('cies.search', ['q' => 'colera']))->assertForbidden();
});

test('guests cannot search diagnoses', function () {
    $this->getJson(route('cies.search', ['q' => 'colera']))->assertUnauthorized();
});

test('the seeder stores the codes with the dot and skips the chapter ranges', function () {
    Cie::query()->delete();

    $this->seed(CieSeeder::class);

    expect(Cie::where('code', 'J06.9')->value('description'))->toBe('Infección aguda de las vías respiratorias superiores, no especificada')
        ->and(Cie::where('code', 'A00')->exists())->toBeTrue()
        ->and(Cie::where('code', 'like', '%-%')->exists())->toBeFalse()
        ->and(Cie::where('code', 'J069')->exists())->toBeFalse();
});
