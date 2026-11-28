<?php

// Template: copy into tests/Feature/Api/V1/<Resource>IsolationTest.php
// and replace Account / accounts with the resource under test.

use App\Models\Account;
use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->intruder = User::factory()->create();
    $this->resource = Account::factory()->for($this->owner)->create();
});

it('hides another user\'s resource on show', function () {
    actingAs($this->intruder)
        ->getJson("/api/v1/accounts/{$this->resource->id}")
        ->assertNotFound();
});

it('refuses to update another user\'s resource', function () {
    actingAs($this->intruder)
        ->patchJson("/api/v1/accounts/{$this->resource->id}", ['name' => 'x'])
        ->assertNotFound();

    expect($this->resource->fresh()->name)->not->toBe('x');
});

it('refuses to delete another user\'s resource', function () {
    actingAs($this->intruder)
        ->deleteJson("/api/v1/accounts/{$this->resource->id}")
        ->assertNotFound();

    expect(Account::find($this->resource->id))->not->toBeNull();
});

it('does not list another user\'s resources', function () {
    actingAs($this->intruder)
        ->getJson('/api/v1/accounts')
        ->assertOk()
        ->assertJsonMissing(['id' => $this->resource->id]);
});

it('sends no-store on financial responses', function () {
    actingAs($this->owner)
        ->getJson('/api/v1/accounts')
        ->assertHeader('Cache-Control', 'no-store, private');
});
