<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

it('returns the authenticated, verified user', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email_verified', true)
        ->assertJsonMissingPath('data.password')
        ->assertJsonMissingPath('data.remember_token');
});

it('answers 401 without a session', function () {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Trebuie să te autentifici.', 'errors' => []]);
});

it('answers 403 to an unverified user on protected routes', function () {
    actingAs(User::factory()->unverified()->create())
        ->getJson('/api/v1/auth/me')
        ->assertForbidden()
        ->assertExactJson(['message' => 'Adresa de email nu a fost verificată încă.', 'errors' => []]);
});

it('returns only the current user, never another one', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    actingAs($owner)
        ->getJson('/api/v1/auth/me')
        ->assertJsonPath('data.id', $owner->id)
        ->assertJsonMissing(['id' => $other->id])
        ->assertJsonMissing(['email' => $other->email]);
});
