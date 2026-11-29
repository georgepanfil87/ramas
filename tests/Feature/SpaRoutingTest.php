<?php

beforeEach(function () {
    $this->withoutVite();
});

it('serves the SPA shell on the root path', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<div id="app"></div>', false)
        ->assertSee('<html lang="ro">', false);
});

it('serves the SPA shell on unknown paths', function (string $path) {
    $this->get($path)
        ->assertOk()
        ->assertSee('<div id="app"></div>', false);
})->with([
    '/orice',
    '/tranzactii/01JABCDEF',
    '/apiary',
    '/updates',
    '/sanctumx',
]);

it('returns a uniform JSON 404 on unknown api paths', function (string $path) {
    $this->get($path)
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json')
        ->assertExactJson([
            'message' => 'Resursa nu a fost găsită.',
            'errors' => [],
        ])
        ->assertSee('"errors":{}', false);
})->with([
    '/api/orice',
    '/api/v1/orice',
    '/api',
]);

it('returns the uniform JSON 404 for unknown api paths with any method', function (string $method) {
    $this->json($method, '/api/v1/nu-exista')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Resursa nu a fost găsită.', 'errors' => []]);
})->with(['POST', 'PATCH', 'PUT', 'DELETE']);

it('does not serve the SPA under /sanctum', function () {
    $this->get('/sanctum/orice')
        ->assertNotFound()
        ->assertDontSee('<div id="app"></div>', false);
});

it('keeps the health check on /up', function () {
    $this->get('/up')->assertOk();
});
