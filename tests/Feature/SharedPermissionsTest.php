<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->mining = Company::forceCreate(['name' => 'Minera', 'slug' => 'minera', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->clinic = Company::forceCreate(['name' => 'Clínica', 'slug' => 'clinica', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);
});

test('the views get the permissions of the user in the current company', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->mining, 'monitor');

    $this->actingAs($user)
        ->get(route('sisat.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->sort()->values()->all() === ['read.dashboard', 'read.documents', 'read.holidays', 'read.risk-matrices', 'read.sisat', 'store.risk-matrices', 'update.risk-matrices', 'update.sisat-security'])
        );
});

test('the permissions change when the user switches company', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->mining, 'monitor');
    assignCompanyRole($user, $this->clinic, 'medical');

    $this->actingAs($user)
        ->put(route('current-company.update', $this->clinic))
        ->assertRedirect();

    $this->get(route('sisat.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('store.femo')
                && ! collect($permissions)->contains('update.sisat-security'))
        );
});

test('the super admin gets every permission, users included', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('sisat.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', config('segsa_permission'))
        );
});

test('only a user with the permission to read users opens the users page', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->mining, 'manager');

    $this->actingAs($user)->get(route('users.index'))->assertForbidden();

    Role::findByName('manager', 'web')->givePermissionTo('read.users');

    $this->get(route('users.index'))->assertOk();
    $this->post(route('users.store'), ['name' => 'Otro'])->assertForbidden();
});
