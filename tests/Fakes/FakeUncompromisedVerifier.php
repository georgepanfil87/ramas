<?php

namespace Tests\Fakes;

use Illuminate\Contracts\Validation\UncompromisedVerifier;

/**
 * Stands in for the Have I Been Pwned check: only the passwords listed here count as leaked.
 */
class FakeUncompromisedVerifier implements UncompromisedVerifier
{
    public const LEAKED = ['parola-scursa-123'];

    /**
     * @param  array{value: string, threshold: int}  $data
     */
    public function verify($data): bool
    {
        return ! in_array($data['value'], self::LEAKED, true);
    }
}
