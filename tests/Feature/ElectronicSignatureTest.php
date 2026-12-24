<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
});

test('only the medical role opens the electronic signature', function (string $role, int $status) {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, $role);

    $this->actingAs($user)->get(route('electronic-signature.index'))->assertStatus($status);
})->with([['medical', 200], ['manager', 403], ['monitor', 403]]);

test('the super admin opens the electronic signature', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('electronic-signature.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('electronic-signature/index'));
});

test('a guest cannot open the electronic signature', function () {
    $this->get(route('electronic-signature.index'))->assertRedirect(route('login'));
});
