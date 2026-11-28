<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

it('allows 5 login attempts per minute for the same email and IP', function () {
    User::factory()->create(['email' => 'ana@example.test']);

    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => 'gresita-123'])
            ->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', ['email' => 'ANA@example.test', 'password' => 'gresita-123'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJsonPath('errors', [])
        ->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Prea multe încercări. Încearcă din nou peste '));

    // Another email from the same IP is still allowed.
    $this->postJson('/api/v1/auth/login', ['email' => 'altcineva@example.test', 'password' => 'gresita-123'])
        ->assertUnprocessable();

    // After a minute the limit resets.
    $this->travel(61)->seconds();
    $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => 'gresita-123'])
        ->assertUnprocessable();
});

it('allows 3 registrations per minute per IP', function () {
    foreach (range(1, 3) as $i) {
        $this->postJson('/api/v1/auth/register', [
            'name' => "Utilizator {$i}", 'email' => "u{$i}@example.test", 'password' => 'o-parola-lunga', 'terms' => true,
        ])->assertCreated();
    }

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Utilizator 4', 'email' => 'u4@example.test', 'password' => 'o-parola-lunga', 'terms' => true,
    ])->assertTooManyRequests();

    // A different IP is not affected.
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->postJson('/api/v1/auth/register', [
            'name' => 'Utilizator 5', 'email' => 'u5@example.test', 'password' => 'o-parola-lunga', 'terms' => true,
        ])->assertCreated();
});

it('allows 3 password reset requests per minute', function () {
    foreach (range(1, 3) as $_) {
        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'ana@example.test'])->assertAccepted();
    }

    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'ana@example.test'])->assertTooManyRequests();
});

it('allows 3 password reset attempts per minute', function () {
    foreach (range(1, 3) as $_) {
        $this->postJson('/api/v1/auth/password/reset', [
            'token' => 'gresit', 'email' => 'ana@example.test', 'password' => 'parola-noua-lunga',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/password/reset', [
        'token' => 'gresit', 'email' => 'ana@example.test', 'password' => 'parola-noua-lunga',
    ])->assertTooManyRequests();
});

it('allows resending the verification email once per minute', function () {
    $user = User::factory()->unverified()->create();

    $this->postJson('/api/v1/auth/email/resend', ['email' => $user->email])->assertAccepted();
    $this->postJson('/api/v1/auth/email/resend', ['email' => $user->email])->assertTooManyRequests();

    $this->travel(61)->seconds();
    $this->postJson('/api/v1/auth/email/resend', ['email' => $user->email])->assertAccepted();
});
