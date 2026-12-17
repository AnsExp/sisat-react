<?php

use App\Models\Holiday;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-16 12:00');
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
    $this->other = createRoleCompany('Zeta');
});

function holidayManager(): User
{
    $user = User::factory()->create();
    assignCompanyRole($user, test()->company, 'manager');

    return $user;
}

function createHoliday(string $date, string $name, ?int $companyId = null, bool $once = false): Holiday
{
    return Holiday::create(['date' => $date, 'name' => $name, 'company_id' => $companyId, 'once' => $once]);
}

test('the list shows the holidays of every company and the own ones that fall in the year', function () {
    $christmas = createHoliday('2020-12-25', 'Navidad');
    createHoliday('2026-02-16', 'Carnaval', once: true);
    createHoliday('2027-02-08', 'Carnaval', once: true);
    $anniversary = createHoliday('2026-03-10', 'Aniversario', $this->company->id);
    createHoliday('2027-01-15', 'Evento futuro', $this->company->id);
    createHoliday('2026-04-01', 'Aniversario Zeta', $this->other->id);

    $this->actingAs(holidayManager())
        ->get(route('holidays.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('holidays/index')
            ->where('year', 2026)
            ->where('holidays', fn ($holidays) => collect($holidays)->map(fn ($holiday) => [$holiday['occurs_on'], $holiday['name'], $holiday['global'], $holiday['can_manage']])->all() === [
                ['2026-02-16', 'Carnaval', true, false],
                ['2026-03-10', 'Aniversario', false, true],
                ['2026-12-25', 'Navidad', true, false],
            ])
            ->where('holidays.2.id', $christmas->id)
            ->where('holidays.2.date', '2020-12-25')
            ->where('holidays.1.id', $anniversary->id)
        );

    $this->actingAs(holidayManager())
        ->get(route('holidays.index', ['year' => 2027]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('year', 2027)
            ->where('holidays', fn ($holidays) => collect($holidays)->pluck('occurs_on', 'name')->all() === ['Evento futuro' => '2027-01-15', 'Carnaval' => '2027-02-08', 'Aniversario' => '2027-03-10', 'Navidad' => '2027-12-25'])
        );
});

test('a year too far shows the current one', function () {
    $this->actingAs(holidayManager())
        ->get(route('holidays.index', ['year' => 1990]))
        ->assertInertia(fn (Assert $page) => $page->where('year', 2026));
});

test('a company registers, edits and deletes its own holidays', function () {
    $user = holidayManager();

    $this->actingAs($user)
        ->post(route('holidays.store'), ['name' => '  Aniversario   Acme ', 'date' => '2026-03-10', 'once' => '0'])
        ->assertRedirect(route('holidays.index', ['year' => 2026]))
        ->assertSessionHasNoErrors();

    $holiday = Holiday::sole();
    expect($holiday->only(['name', 'once', 'company_id']))->toBe(['name' => 'Aniversario Acme', 'once' => false, 'company_id' => $this->company->id])
        ->and($holiday->date->toDateString())->toBe('2026-03-10');

    $this->actingAs($user)
        ->put(route('holidays.update', $holiday), ['name' => 'Jornada interna', 'date' => '2027-05-04', 'once' => '1'])
        ->assertRedirect(route('holidays.index', ['year' => 2027]));

    expect($holiday->fresh()->only(['name', 'once', 'company_id']))->toBe(['name' => 'Jornada interna', 'once' => true, 'company_id' => $this->company->id]);

    $this->actingAs($user)->delete(route('holidays.destroy', $holiday))->assertRedirect();

    expect(Holiday::count())->toBe(0);
});

test('a company can not register, edit or delete the holidays of every company nor of another company', function () {
    $user = holidayManager();
    $national = createHoliday('2020-12-25', 'Navidad');
    $foreign = createHoliday('2026-04-01', 'Aniversario Zeta', $this->other->id);

    $this->actingAs($user)->put(route('holidays.update', $national), ['name' => 'Otro', 'date' => '2020-12-25'])->assertForbidden();
    $this->actingAs($user)->delete(route('holidays.destroy', $national))->assertForbidden();
    $this->actingAs($user)->put(route('holidays.update', $foreign), ['name' => 'Otro', 'date' => '2026-04-01'])->assertNotFound();
    $this->actingAs($user)->delete(route('holidays.destroy', $foreign))->assertNotFound();

    expect(Holiday::count())->toBe(2)
        ->and($national->fresh()->name)->toBe('Navidad')
        ->and($foreign->fresh()->name)->toBe('Aniversario Zeta');
});

test('nobody registers, edits or deletes the holidays of every company from the page, not even the super admin', function () {
    $admin = User::factory()->superAdmin()->create();
    $national = createHoliday('2020-12-25', 'Navidad');

    $this->actingAs($admin)
        ->withSession(['current_company_id' => $this->company->id])
        ->post(route('holidays.store'), ['name' => 'Puente', 'date' => '2026-12-24', 'once' => '1', 'global' => '1'])
        ->assertSessionHasNoErrors();

    // The "global" field is ignored: it is a holiday of the current company.
    expect(Holiday::where('name', 'Puente')->sole()->company_id)->toBe($this->company->id);

    $this->actingAs($admin)
        ->withSession(['current_company_id' => $this->company->id])
        ->get(route('holidays.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('canManageGlobal')
            ->where('holidays', fn ($holidays) => collect($holidays)->pluck('can_manage', 'name')->all() === ['Puente' => true, 'Navidad' => false])
        );

    $this->actingAs($admin)->withSession(['current_company_id' => $this->company->id])
        ->put(route('holidays.update', $national), ['name' => 'Otro', 'date' => '2020-12-25'])->assertForbidden();
    $this->actingAs($admin)->withSession(['current_company_id' => $this->company->id])
        ->delete(route('holidays.destroy', $national))->assertForbidden();

    expect($national->fresh()->name)->toBe('Navidad');
});

test('there can not be two holidays on the same day, counting those of every company and the repeated ones', function (string $date, bool $once, bool $taken) {
    createHoliday('2020-12-25', 'Navidad');
    createHoliday('2026-02-16', 'Carnaval', once: true);
    createHoliday('2026-03-10', 'Aniversario', $this->company->id);
    createHoliday('2026-04-01', 'Aniversario Zeta', $this->other->id);
    createHoliday('2027-06-15', 'Jornada interna', $this->company->id, once: true);

    $response = $this->actingAs(holidayManager())
        ->post(route('holidays.store'), ['name' => 'Nuevo', 'date' => $date, 'once' => $once ? '1' : '0']);

    $taken ? $response->assertInvalid(['date']) : $response->assertSessionHasNoErrors();
})->with([
    'on a repeated holiday of every company' => ['2026-12-25', true, true],
    'repeated, on a repeated one of every company' => ['2030-12-25', false, true],
    'on a holiday of every company of that date' => ['2026-02-16', true, true],
    'the same day of another year' => ['2027-02-16', true, false],
    'repeated from before a single date holiday' => ['2025-02-16', false, true],
    'repeated from after a single date holiday' => ['2027-02-16', false, false],
    'on a repeated one of the company, years later' => ['2031-03-10', true, true],
    'single date before the repeated one starts' => ['2025-03-10', true, false],
    'repeated, on a single date of the company' => ['2026-06-15', false, true],
    'on a holiday of another company' => ['2026-04-01', true, false],
    'a free day' => ['2026-07-07', true, false],
]);

test('the message names the holiday already on that day, and a holiday keeps its own day when edited', function () {
    $user = holidayManager();
    createHoliday('2020-12-25', 'Navidad');
    $anniversary = createHoliday('2026-03-10', 'Aniversario', $this->company->id);

    $this->actingAs($user)
        ->post(route('holidays.store'), ['name' => 'Fiesta', 'date' => '2026-12-25', 'once' => '1'])
        ->assertInvalid(['date' => 'Esa fecha ya es «Navidad» (feriado de todas las empresas)']);

    $this->actingAs($user)
        ->put(route('holidays.update', $anniversary), ['name' => 'Aniversario Acme', 'date' => '2026-03-10', 'once' => '0'])
        ->assertSessionHasNoErrors();
    $this->actingAs($user)
        ->post(route('holidays.store'), ['name' => '', 'date' => 'mañana'])
        ->assertInvalid(['name', 'date']);
});

test('the holidays follow the permissions of each role', function (string $role, int $read, int $store) {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, $role);

    $this->actingAs($user)->get(route('holidays.index'))->assertStatus($read);
    $this->actingAs($user)->post(route('holidays.store'), ['name' => 'Feriado', 'date' => '2026-03-10'])->assertStatus($store);
})->with([
    'manager' => ['manager', 200, 302],
    'monitor' => ['monitor', 200, 403],
    'medical' => ['medical', 200, 403],
]);

test('deleting a company deletes its holidays, not those of every company', function () {
    createHoliday('2026-03-10', 'Aniversario', $this->company->id);
    createHoliday('2020-12-25', 'Navidad');

    $this->company->delete();

    expect(Holiday::pluck('name')->all())->toBe(['Navidad']);
});
