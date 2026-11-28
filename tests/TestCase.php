<?php

namespace Tests;

use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Tests\Fakes\FakeUncompromisedVerifier;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests never touch the network (CLAUDE.md §4).
        Http::preventStrayRequests();
        $this->app->instance(UncompromisedVerifier::class, new FakeUncompromisedVerifier);

        // Requests come from the SPA's own origin, so Sanctum treats them as stateful (session + cookie).
        $this->withHeader('Referer', 'http://localhost');
    }
}
