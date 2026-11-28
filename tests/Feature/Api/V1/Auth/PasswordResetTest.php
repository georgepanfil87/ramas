<?php

use App\Models\User;
use App\Notifications\Auth\ResetPasswordNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'ana@example.test']);
});

it('sends a reset link and answers without revealing whether the account exists', function () {
    Notification::fake();

    foreach (['ana@example.test', 'nimeni@example.test'] as $email) {
        $this->postJson('/api/v1/auth/password/forgot', ['email' => $email])
            ->assertAccepted()
            ->assertExactJson(['message' => 'Dacă există un cont cu acest email, ți-am trimis un link pentru resetarea parolei.']);
    }

    Notification::assertSentToTimes($this->user, ResetPasswordNotification::class, 1);
});

it('links to the SPA reset page, in Romanian', function () {
    $mail = (new ResetPasswordNotification('token-123'))->toMail($this->user);

    expect($mail->subject)->toBe('Resetează parola pentru Rămas')
        ->and($mail->actionText)->toBe('Alege o parolă nouă')
        ->and($mail->actionUrl)->toBe(url('/reset-password/token-123').'?email=ana%40example.test');
});

it('resets the password with a valid token and ends existing sessions', function () {
    $token = Password::broker()->createToken($this->user);
    DB::table('sessions')->insert([
        'id' => 'sesiune-veche', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => time(),
    ]);

    $this->postJson('/api/v1/auth/password/reset', [
        'token' => $token,
        'email' => 'ana@example.test',
        'password' => 'parola-noua-lunga',
    ])->assertOk()->assertExactJson(['message' => 'Parola a fost schimbată. Te poți autentifica cu parola nouă.']);

    expect(Hash::check('parola-noua-lunga', $this->user->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $this->user->id)->exists())->toBeFalse();
});

it('rejects an invalid token', function () {
    $this->postJson('/api/v1/auth/password/reset', [
        'token' => 'token-gresit',
        'email' => 'ana@example.test',
        'password' => 'parola-noua-lunga',
    ])->assertUnprocessable()->assertJsonPath('errors.email.0', 'Linkul de resetare nu este valid sau a expirat.');

    expect(Hash::check('parola-noua-lunga', $this->user->fresh()->password))->toBeFalse();
});

it('rejects an expired token', function () {
    $token = Password::broker()->createToken($this->user);

    $this->travel(61)->minutes();

    $this->postJson('/api/v1/auth/password/reset', [
        'token' => $token,
        'email' => 'ana@example.test',
        'password' => 'parola-noua-lunga',
    ])->assertUnprocessable()->assertJsonPath('errors.email.0', 'Linkul de resetare nu este valid sau a expirat.');
});

it('applies the same password rules as registration', function () {
    $token = Password::broker()->createToken($this->user);

    $this->postJson('/api/v1/auth/password/reset', ['token' => $token, 'email' => 'ana@example.test', 'password' => 'scurta'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.password.0', 'Câmpul parolă trebuie să aibă cel puțin 10 caractere.');

    $this->postJson('/api/v1/auth/password/reset', ['token' => $token, 'email' => 'ana@example.test', 'password' => 'parola-scursa-123'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.password.0', 'Această parolă a apărut într-o scurgere de date publică. Alege altă parolă.');
});
