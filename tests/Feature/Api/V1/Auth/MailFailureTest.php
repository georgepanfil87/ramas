<?php

use App\Models\User;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportException;

/**
 * The SMTP provider is down or not configured (e.g. Render without MAIL_* secrets).
 * Simulated without network: every outgoing message fails with a transport error.
 */
beforeEach(function () {
    Event::listen(MessageSending::class, function (): never {
        throw new TransportException('Connection could not be established with host "smtp.invalid" for <ana@example.test>');
    });
    Log::spy();
});

function assertMailFailureLoggedWithoutAddress(): void
{
    Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $message === 'mail.transport_failed'
        && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'ana@example.test'));
}

it('still creates the account and answers 201 when the verification email cannot be sent', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'o-parola-lunga', 'terms' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Contul a fost creat. Ți-am trimis un email cu linkul de verificare.');

    expect(User::query()->where('email', 'ana@example.test')->exists())->toBeTrue();
    assertMailFailureLoggedWithoutAddress();
});

it('keeps the neutral answer for resend when the email cannot be sent', function () {
    User::factory()->unverified()->create(['email' => 'ana@example.test']);

    $this->postJson('/api/v1/auth/email/resend', ['email' => 'ana@example.test'])
        ->assertAccepted()
        ->assertJsonPath('message', 'Dacă există un cont neverificat cu acest email, ți-am trimis un link nou de verificare.');

    assertMailFailureLoggedWithoutAddress();
});

it('keeps the neutral answer for forgot password when the email cannot be sent', function () {
    User::factory()->create(['email' => 'ana@example.test']);

    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'ana@example.test'])
        ->assertAccepted()
        ->assertJsonPath('message', 'Dacă există un cont cu acest email, ți-am trimis un link pentru resetarea parolei.');

    assertMailFailureLoggedWithoutAddress();
});
