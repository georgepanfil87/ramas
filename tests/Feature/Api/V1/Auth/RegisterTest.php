<?php

use App\Models\User;
use App\Notifications\Auth\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

function registerPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ana Popescu',
        'email' => 'ana@example.test',
        'password' => 'o-parola-lunga',
        'terms' => true,
    ], $overrides);
}

it('creates an unverified account with the default settings and sends the verification email', function () {
    $this->postJson('/api/v1/auth/register', registerPayload())
        ->assertCreated()
        ->assertExactJson(['message' => 'Contul a fost creat. Ți-am trimis un email cu linkul de verificare.'])
        ->assertHeader('Cache-Control', 'no-store, private');

    $user = User::query()->where('email', 'ana@example.test')->sole();

    expect($user->id)->toBeString()->toHaveLength(26)
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->base_currency)->toBe('RON')
        ->and($user->salary_day)->toBe(1)
        ->and($user->cycle_mode)->toBe('salary')
        ->and($user->include_carryover)->toBeTrue()
        ->and($user->timezone)->toBe('Europe/Bucharest')
        ->and($user->onboarded_at)->toBeNull();

    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

it('does not log the user in after registering', function () {
    $this->postJson('/api/v1/auth/register', registerPayload())->assertCreated();

    $this->assertGuest('web');
});

it('stores the email in lower case', function () {
    $this->postJson('/api/v1/auth/register', registerPayload(['email' => '  Ana@Example.TEST ']))->assertCreated();

    expect(User::query()->where('email', 'ana@example.test')->exists())->toBeTrue();
});

it('rejects a password shorter than 10 characters', function () {
    $this->postJson('/api/v1/auth/register', registerPayload(['password' => 'scurta123']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.password.0', 'Câmpul parolă trebuie să aibă cel puțin 10 caractere.');
});

it('rejects a password that appeared in a data breach', function () {
    $this->postJson('/api/v1/auth/register', registerPayload(['password' => 'parola-scursa-123']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.password.0', 'Această parolă a apărut într-o scurgere de date publică. Alege altă parolă.');
});

it('rejects an email that is already registered, case-insensitively', function () {
    User::factory()->create(['email' => 'ana@example.test']);

    $this->postJson('/api/v1/auth/register', registerPayload(['email' => 'ANA@example.test']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Există deja un cont cu acest email.');
});

it('requires name, email and password, with Romanian messages', function () {
    $this->postJson('/api/v1/auth/register', [])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Câmpul nume este obligatoriu. (și încă 3 erori)')
        ->assertJsonPath('errors.name.0', 'Câmpul nume este obligatoriu.')
        ->assertJsonPath('errors.email.0', 'Câmpul email este obligatoriu.')
        ->assertJsonPath('errors.password.0', 'Câmpul parolă este obligatoriu.');
});

it('requires accepting the Terms and the Privacy policy', function () {
    foreach ([[], ['terms' => false]] as $override) {
        $payload = registerPayload($override);
        if ($override === []) {
            unset($payload['terms']);
        }

        $this->postJson('/api/v1/auth/register', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.terms.0', 'Trebuie să accepți Termenii și Politica de confidențialitate.');
    }

    expect(User::query()->count())->toBe(0);
});

it('rejects an invalid email address', function () {
    $this->postJson('/api/v1/auth/register', registerPayload(['email' => 'nu-e-email']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Câmpul email trebuie să fie o adresă de email validă.');
});
