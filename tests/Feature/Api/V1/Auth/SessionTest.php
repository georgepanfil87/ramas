<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create([
        'email' => 'ana@example.test',
        'password' => 'o-parola-lunga',
    ]);
});

it('logs in with correct credentials and returns the user', function () {
    $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => 'o-parola-lunga'])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson(['data' => [
            'id' => $this->user->id,
            'name' => $this->user->name,
            'email' => 'ana@example.test',
            'email_verified' => true,
            'base_currency' => 'RON',
            'salary_day' => 1,
            'cycle_mode' => 'salary',
            'include_carryover' => true,
            'timezone' => 'Europe/Bucharest',
            'onboarded_at' => null,
        ]]);

    $this->assertAuthenticatedAs($this->user, 'web');
});

it('accepts the email in any case', function () {
    $this->postJson('/api/v1/auth/login', ['email' => 'ANA@Example.test', 'password' => 'o-parola-lunga'])
        ->assertOk();
});

it('rejects a wrong password without saying which field was wrong', function () {
    $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => 'parola-gresita'])
        ->assertUnprocessable()
        ->assertExactJson([
            'message' => 'Emailul sau parola nu sunt corecte.',
            'errors' => ['email' => ['Emailul sau parola nu sunt corecte.']],
        ]);

    $this->assertGuest('web');
});

it('rejects an unknown email with the same message', function () {
    $this->postJson('/api/v1/auth/login', ['email' => 'nimeni@example.test', 'password' => 'o-parola-lunga'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Emailul sau parola nu sunt corecte.');
});

it('lets an unverified user log in, reporting the verification status', function () {
    $unverified = User::factory()->unverified()->create(['password' => 'o-parola-lunga']);

    $this->postJson('/api/v1/auth/login', ['email' => $unverified->email, 'password' => 'o-parola-lunga'])
        ->assertOk()
        ->assertJsonPath('data.email_verified', false);
});

it('logs out and ends the session', function () {
    $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => 'o-parola-lunga'])->assertOk();

    $this->postJson('/api/v1/auth/logout')->assertNoContent();

    $this->assertGuest('web');
});

it('answers 401 with a uniform error when logging out without a session', function () {
    $this->postJson('/api/v1/auth/logout')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Trebuie să te autentifici.', 'errors' => []]);
});

it('issues the CSRF cookie for the SPA', function () {
    $this->get('/sanctum/csrf-cookie')
        ->assertNoContent()
        ->assertCookie('XSRF-TOKEN');
});
