<?php

namespace Tests\Fakes;

use App\Domain\Fx\BnrClient;
use App\Domain\Fx\BnrUnavailable;

/**
 * Serves the synthetic XML files from tests/Fixtures/bnr instead of www.bnr.ro, and records calls.
 * `unavailable()` simulates BNR being down (timeouts, HTTP errors).
 */
final class FakeBnrClient implements BnrClient
{
    private bool $down = false;

    /** @var array<string, string> file key => fixture file name */
    private array $files = [
        '10days' => 'nbrfxrates10days.xml',
        'year-2026' => 'nbrfxrates2026.xml',
        'year-2025' => 'nbrfxrates2025.xml',
    ];

    /** @var list<string> */
    public array $calls = [];

    public function unavailable(): self
    {
        $this->down = true;

        return $this;
    }

    public function serve(string $key, string $fixture): self
    {
        $this->files[$key] = $fixture;

        return $this;
    }

    public function lastTenDays(): string
    {
        return $this->respond('10days');
    }

    public function year(int $year): string
    {
        return $this->respond("year-{$year}");
    }

    private function respond(string $key): string
    {
        $this->calls[] = $key;

        if ($this->down) {
            throw BnrUnavailable::because('connection failed');
        }

        if (! isset($this->files[$key])) {
            throw BnrUnavailable::because('HTTP 404');
        }

        return (string) file_get_contents(__DIR__.'/../Fixtures/bnr/'.$this->files[$key]);
    }
}
