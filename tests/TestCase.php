<?php

namespace Tests;

use App\Domain\Fx\BnrClient;
use App\Models\User;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Fakes\FakeBnrClient;
use Tests\Fakes\FakeUncompromisedVerifier;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests never touch the network (CLAUDE.md §4).
        Http::preventStrayRequests();
        $this->app->instance(UncompromisedVerifier::class, new FakeUncompromisedVerifier);
        $this->app->instance(BnrClient::class, new FakeBnrClient);

        // Requests come from the SPA's own origin, so Sanctum treats them as stateful (session + cookie).
        $this->withHeader('Referer', 'http://localhost');
    }

    /**
     * Isolation check (CLAUDE.md §2): another, verified user calling `$method $uri` gets the uniform 404
     * and `$resource` stays exactly as it was. Use it for every show/update/delete endpoint.
     *
     * @param  array<string, mixed>  $payload
     * @return TestResponse<Response>
     */
    protected function assertIsolated(
        Model $resource,
        string $method,
        string $uri,
        array $payload = [],
        ?User $intruder = null,
    ): TestResponse {
        $intruder ??= User::factory()->create();
        $before = $resource->newQueryWithoutScopes()->find($resource->getKey())?->getAttributes();
        Assert::assertNotNull($before, 'assertIsolated: the resource must exist before the request.');

        $response = $this->actingAs($intruder)->json($method, $uri, $payload);

        $response->assertNotFound()->assertExactJson(['message' => 'Resursa nu a fost găsită.', 'errors' => []]);

        $after = $resource->newQueryWithoutScopes()->find($resource->getKey())?->getAttributes();
        Assert::assertSame($before, $after, "assertIsolated: {$method} {$uri} changed another user's resource.");

        return $response;
    }
}
