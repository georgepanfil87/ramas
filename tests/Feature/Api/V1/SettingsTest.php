<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('updates the cycle settings and returns the user', function () {
    actingAs($this->user)
        ->patchJson('/api/v1/settings', [
            'salary_day' => 10,
            'cycle_mode' => 'calendar',
            'include_carryover' => false,
            'timezone' => 'Europe/London',
        ])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('data.id', $this->user->id)
        ->assertJsonPath('data.salary_day', 10)
        ->assertJsonPath('data.cycle_mode', 'calendar')
        ->assertJsonPath('data.include_carryover', false)
        ->assertJsonPath('data.timezone', 'Europe/London');

    $this->user->refresh();
    expect($this->user->salary_day)->toBe(10)
        ->and($this->user->cycle_mode)->toBe('calendar')
        ->and($this->user->include_carryover)->toBeFalse()
        ->and($this->user->timezone)->toBe('Europe/London');
});

it('changes only the fields that are sent', function () {
    actingAs($this->user)->patchJson('/api/v1/settings', ['salary_day' => 25])->assertOk();

    $this->user->refresh();
    expect($this->user->salary_day)->toBe(25)
        ->and($this->user->cycle_mode)->toBe('salary')
        ->and($this->user->include_carryover)->toBeTrue()
        ->and($this->user->timezone)->toBe('Europe/Bucharest');
});

it('accepts salary_day from 1 to 31', function (int $day) {
    actingAs($this->user)->patchJson('/api/v1/settings', ['salary_day' => $day])->assertOk();

    expect($this->user->refresh()->salary_day)->toBe($day);
})->with([1, 15, 31]);

it('rejects salary_day outside 1–31', function (mixed $day, string $message) {
    actingAs($this->user)
        ->patchJson('/api/v1/settings', ['salary_day' => $day])
        ->assertUnprocessable()
        ->assertJsonPath('errors.salary_day.0', $message);

    expect($this->user->refresh()->salary_day)->toBe(1);
})->with([
    [0, 'Câmpul ziua salariului trebuie să fie între 1 și 31.'],
    [32, 'Câmpul ziua salariului trebuie să fie între 1 și 31.'],
    [-5, 'Câmpul ziua salariului trebuie să fie între 1 și 31.'],
    ['zece', 'Câmpul ziua salariului trebuie să fie un număr întreg.'],
    [10.5, 'Câmpul ziua salariului trebuie să fie un număr întreg.'],
]);

it('accepts IANA time zones', function (string $timezone) {
    actingAs($this->user)->patchJson('/api/v1/settings', ['timezone' => $timezone])->assertOk();

    expect($this->user->refresh()->timezone)->toBe($timezone);
})->with(['Europe/Bucharest', 'America/New_York', 'Asia/Kolkata', 'UTC']);

it('rejects time zones that are not in the IANA list', function (string $timezone) {
    actingAs($this->user)
        ->patchJson('/api/v1/settings', ['timezone' => $timezone])
        ->assertUnprocessable()
        ->assertJsonPath('errors.timezone.0', 'Câmpul fus orar trebuie să fie un fus orar valid.');

    expect($this->user->refresh()->timezone)->toBe('Europe/Bucharest');
})->with(['Europe/Atlantis', 'GMT+2', 'bucharest']);

it('does not accept an empty time zone', function () {
    actingAs($this->user)
        ->patchJson('/api/v1/settings', ['timezone' => ''])
        ->assertUnprocessable()
        ->assertJsonPath('errors.timezone.0', 'Câmpul fus orar este obligatoriu.');
});

it('rejects an unknown cycle mode and a non-boolean carryover', function () {
    actingAs($this->user)
        ->patchJson('/api/v1/settings', ['cycle_mode' => 'weekly', 'include_carryover' => 'poate'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.cycle_mode.0', 'Valoarea aleasă pentru tip ciclu nu este validă.')
        ->assertJsonPath('errors.include_carryover.0', 'Câmpul include ce a rămas din ciclul anterior trebuie să fie adevărat sau fals.');
});

it('ignores fields that are not settings', function () {
    actingAs($this->user)
        ->patchJson('/api/v1/settings', [
            'salary_day' => 5,
            'email' => 'alt@example.test',
            'base_currency' => 'EUR',
            'email_verified_at' => null,
            'onboarded_at' => '2026-01-01',
        ])
        ->assertOk();

    $fresh = $this->user->fresh();
    expect($fresh->salary_day)->toBe(5)
        ->and($fresh->email)->toBe($this->user->email)
        ->and($fresh->base_currency)->toBe('RON')
        ->and($fresh->email_verified_at)->not->toBeNull()
        ->and($fresh->onboarded_at)->toBeNull();
});

it('answers 401 without a session and 403 to an unverified user', function () {
    $this->patchJson('/api/v1/settings', ['salary_day' => 10])->assertUnauthorized();

    actingAs(User::factory()->unverified()->create())
        ->patchJson('/api/v1/settings', ['salary_day' => 10])
        ->assertForbidden();
});

describe('isolation', function () {
    it('changes only the authenticated user\'s settings, never another user\'s', function () {
        $other = User::factory()->create(['salary_day' => 3, 'timezone' => 'Europe/Paris']);

        actingAs($this->user)
            ->patchJson('/api/v1/settings', ['salary_day' => 20, 'timezone' => 'Asia/Tokyo'])
            ->assertOk()
            ->assertJsonPath('data.id', $this->user->id)
            ->assertJsonMissing(['id' => $other->id]);

        $other->refresh();
        expect($other->salary_day)->toBe(3)
            ->and($other->timezone)->toBe('Europe/Paris');
    });

    it('cannot target another user through the payload', function () {
        $other = User::factory()->create();

        actingAs($this->user)
            ->patchJson('/api/v1/settings', ['id' => $other->id, 'user_id' => $other->id, 'salary_day' => 28])
            ->assertOk()
            ->assertJsonPath('data.id', $this->user->id);

        expect($other->refresh()->salary_day)->toBe(1)
            ->and($this->user->refresh()->salary_day)->toBe(28);
    });

    it('has no URL that addresses another user\'s settings', function () {
        $other = User::factory()->create();

        $this->assertIsolated($other, 'PATCH', "/api/v1/settings/{$other->id}", ['salary_day' => 15], $this->user);
    });
});
