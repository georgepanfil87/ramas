<?php

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Mailer\Exception\TransportException;

it('ignores Bearer tokens: API tokens are not used, the answer is a uniform 401', function () {
    $this->withToken('1|un-token-oarecare')
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Trebuie să te autentifici.', 'errors' => []]);
});

it('refuses a login without a session the same way for right and wrong passwords', function () {
    User::factory()->create(['email' => 'ana@example.test', 'password' => 'o-parola-lunga']);

    foreach (['o-parola-lunga', 'parola-gresita'] as $password) {
        $this->withoutHeader('Referer')
            ->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => $password])
            ->assertStatus(419)
            ->assertExactJson(['message' => 'Sesiunea a expirat. Reîncarcă pagina și încearcă din nou.', 'errors' => []]);
    }

    $this->assertGuest('web');
});

it('rejects passwords longer than bcrypt can hash (72 bytes)', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Ana', 'email' => 'ana@example.test', 'password' => str_repeat('ă', 37), 'terms' => true, // 74 bytes
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.password.0', 'Parola este prea lungă (maximum 72 de caractere fără diacritice).');

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Ana', 'email' => 'ana@example.test', 'password' => str_repeat('a', 72), 'terms' => true,
    ])->assertCreated();
});

it('answers unexpected API errors with a uniform 500 that hides internals', function () {
    config(['app.debug' => false]);
    Route::middleware('api')->get('api/v1/_test/boom', fn () => throw new RuntimeException('detaliu intern secret'));

    $this->getJson('/api/v1/_test/boom')
        ->assertStatus(500)
        ->assertExactJson(['message' => 'A apărut o eroare. Încearcă din nou.', 'errors' => []]);
});

it('keeps validation errors as 422 when debug is off', function () {
    config(['app.debug' => false]);

    $this->postJson('/api/v1/auth/register', [])->assertUnprocessable();
});

it('logs mail transport failures without the recipient address', function () {
    Log::spy();

    report(new TransportException('550 <ana@example.test> rejected'));

    Log::shouldHaveReceived('error')->once()->withArgs(function (string $message, array $context): bool {
        return $message === 'mail.transport_failed'
            && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'ana@example.test');
    });
});
