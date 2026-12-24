<?php

use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
    $this->other = createRoleCompany('Zeta');
    $this->manager = User::factory()->create(['name' => 'Gerente']);
    assignCompanyRole($this->manager, $this->company, 'manager');
});

test('creating, updating and deleting a record through the app is audited with its values', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin)
        ->post(route('holidays.store'), ['name' => 'Aniversario', 'date' => '2026-03-10', 'once' => '0']);
    $holiday = Holiday::sole();

    $this->put(route('holidays.update', $holiday), ['name' => 'Jornada interna', 'date' => '2026-03-10', 'once' => '0']);
    $this->delete(route('holidays.destroy', $holiday));

    $logs = AuditLog::orderBy('id')->get();

    expect($logs->pluck('action')->all())->toBe(['created', 'updated', 'deleted'])
        ->and($logs->pluck('table')->unique()->all())->toBe(['holidays'])
        ->and($logs->pluck('record_id')->unique()->all())->toBe([$holiday->id])
        ->and($logs->pluck('user_id')->unique()->all())->toBe([$admin->id])
        ->and($logs->pluck('company_id')->unique()->all())->toBe([$this->company->id])
        ->and($logs[0]->old_data)->toBeNull()
        ->and($logs[0]->new_data)->toMatchArray(['name' => 'Aniversario'])
        ->and($logs[0]->new_data)->not->toHaveKeys(['created_at', 'updated_at'])
        ->and($logs[1]->old_data)->toBe(['name' => 'Aniversario'])
        ->and($logs[1]->new_data)->toBe(['name' => 'Jornada interna'])
        ->and($logs[2]->old_data)->toMatchArray(['name' => 'Jornada interna'])
        ->and($logs[2]->new_data)->toBeNull()
        ->and($logs[0]->ip_address)->toBe('127.0.0.1');
});

test('writes without a signed-in user, such as seeders, are not audited', function () {
    Holiday::create(['date' => '2026-03-10', 'name' => 'Aniversario', 'company_id' => $this->company->id]);

    expect(AuditLog::count())->toBe(0);
});

test('hidden attributes such as the password are never audited, nor an update with no change', function () {
    $this->actingAs($this->manager);

    $this->manager->update(['password' => 'otra-clave-segura']);
    $this->manager->touch();

    expect(AuditLog::count())->toBe(0);

    $this->manager->update(['name' => 'Gerente General', 'password' => 'otra-clave-mas']);

    expect(AuditLog::sole()->only(['table', 'old_data', 'new_data']))->toBe([
        'table' => 'users',
        'old_data' => ['name' => 'Gerente'],
        'new_data' => ['name' => 'Gerente General'],
    ]);
});

test('the audit log is only for super admins for now', function () {
    $this->actingAs($this->manager)->get(route('audit-logs.index'))->assertForbidden();
    $this->actingAs(User::factory()->superAdmin()->create())->get(route('audit-logs.index'))->assertOk();
});

test('the audit log lists the current company entries filtered by user, record and action', function () {
    $admin = User::factory()->superAdmin()->create(['name' => 'Admin']);
    $log = fn (User $user, int $companyId, string $table, string $action) => AuditLog::create([
        'user_id' => $user->id, 'company_id' => $companyId, 'table' => $table, 'record_id' => 1,
        'action' => $action, 'ip_address' => '127.0.0.1', 'agent' => 'test', 'new_data' => ['name' => 'x'],
    ]);
    $log($this->manager, $this->company->id, 'holidays', 'created');
    $log($this->manager, $this->company->id, 'employees', 'updated');
    $log($admin, $this->company->id, 'employees', 'deleted');
    $log($admin, $this->other->id, 'trainings', 'created');

    $this->actingAs($admin)
        ->withSession(['current_company_id' => $this->company->id])
        ->get(route('audit-logs.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit-logs/index')
            ->where('users', [['value' => (string) $admin->id, 'label' => 'Admin'], ['value' => (string) $this->manager->id, 'label' => 'Gerente']])
            ->where('tables', [['value' => 'holidays', 'label' => 'Días festivos'], ['value' => 'employees', 'label' => 'Empleados']])
            ->loadDeferredProps(fn (Assert $page) => $page->count('data.data', 3))
        );

    $this->get(route('audit-logs.index', ['user' => $this->manager->id, 'table' => 'employees', 'action' => 'updated']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', ['user' => (string) $this->manager->id, 'table' => 'employees', 'action' => 'updated'])
            ->loadDeferredProps(fn (Assert $page) => $page
                ->count('data.data', 1)
                ->where('data.data.0.table_label', 'Empleados')
                ->where('data.data.0.action_label', 'Modificación')
                ->where('data.data.0.user', 'Gerente')
            )
        );
});
