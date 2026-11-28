<?php

use App\Models\User;
use App\Notifications\Auth\VerifyEmailNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

function verificationLinkFor(User $user): string
{
    return (new VerifyEmailNotification)->verificationUrl($user);
}

beforeEach(function () {
    $this->user = User::factory()->unverified()->create();
});

it('verifies the email from the signed link, without a session, and redirects to login', function () {
    Event::fake([Verified::class]);

    $this->get(verificationLinkFor($this->user))
        ->assertRedirect(url('/login').'?verified=ok');

    expect($this->user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

it('rejects an expired link', function () {
    $link = verificationLinkFor($this->user);

    $this->travel(61)->minutes();

    $this->get($link)->assertRedirect(url('/login').'?verified=expired');

    expect($this->user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects a link with a tampered signature', function () {
    $this->get(verificationLinkFor($this->user).'x')
        ->assertRedirect(url('/login').'?verified=invalid');

    expect($this->user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects a link signed for another user', function () {
    $other = User::factory()->unverified()->create();
    $link = str_replace($this->user->id, $other->id, verificationLinkFor($this->user));

    $this->get($link)->assertRedirect(url('/login').'?verified=invalid');

    expect($other->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects a link whose email hash no longer matches', function () {
    $link = verificationLinkFor($this->user);
    $this->user->forceFill(['email' => 'alt@example.test'])->save();

    $this->get($link)->assertRedirect(url('/login').'?verified=invalid');

    expect($this->user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('treats an already verified account as ok', function () {
    $verified = User::factory()->create();

    $this->get(verificationLinkFor($verified))->assertRedirect(url('/login').'?verified=ok');
});

it('sends the verification email in Romanian, with a link valid for 60 minutes', function () {
    $mail = (new VerifyEmailNotification)->toMail($this->user);

    expect($mail->subject)->toBe('Confirmă adresa de email pentru Rămas')
        ->and($mail->actionText)->toBe('Confirmă emailul')
        ->and($mail->actionUrl)->toContain('/api/v1/auth/email/verify/'.$this->user->id.'/')
        ->and($mail->actionUrl)->toContain('signature=')
        ->and(implode(' ', $mail->outroLines))->toContain('60 de minute');
});

it('resends the verification email to an unverified account', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/email/resend', ['email' => $this->user->email])
        ->assertAccepted()
        ->assertExactJson(['message' => 'Dacă există un cont neverificat cu acest email, ți-am trimis un link nou de verificare.']);

    Notification::assertSentTo($this->user, VerifyEmailNotification::class);
});

it('gives the same answer for unknown or already verified emails, without sending anything', function () {
    Notification::fake();
    $verified = User::factory()->create();

    foreach (['nimeni@example.test', $verified->email] as $email) {
        $this->postJson('/api/v1/auth/email/resend', ['email' => $email])
            ->assertAccepted()
            ->assertExactJson(['message' => 'Dacă există un cont neverificat cu acest email, ți-am trimis un link nou de verificare.']);
    }

    Notification::assertNothingSent();
});
