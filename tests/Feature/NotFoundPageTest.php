<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('an unknown url renders the not found page', function () {
    $this->get('/esta-pagina-no-existe')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/not-found')
            ->where('auth.user', null)
        );
});

test('a missing record renders the not found page with the signed in user', function () {
    $user = User::factory()->superAdmin()->create();

    $this->actingAs($user)
        ->get(route('companies.show', 'empresa-inexistente'))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/not-found')
            ->where('auth.user.id', $user->id)
        );
});

test('json requests keep the json 404 response', function () {
    $this->getJson('/esta-pagina-no-existe')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
