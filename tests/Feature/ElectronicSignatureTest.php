<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
});

test('every role opens the electronic signature', function (string $role) {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, $role);

    $this->actingAs($user)->get(route('electronic-signature.index'))->assertOk();
})->with(['medical', 'manager', 'monitor']);

test('the super admin opens the electronic signature', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('electronic-signature.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('electronic-signature/index'));
});

test('a guest cannot open the electronic signature', function () {
    $this->get(route('electronic-signature.index'))->assertRedirect(route('login'));
});
