<?php

namespace App\Domain\Fx;

/**
 * Source of BNR reference-rate XML files (docs/domeniu.md §2). The only network access of the FX layer;
 * tests replace it with Tests\Fakes\FakeBnrClient (CLAUDE.md §4: tests never touch the network).
 */
interface BnrClient
{
    /**
     * nbrfxrates10days.xml: the last 10 published days.
     *
     * @throws BnrUnavailable
     */
    public function lastTenDays(): string;

    /**
     * nbrfxrates{YYYY}.xml: the whole year.
     *
     * @throws BnrUnavailable
     */
    public function year(int $year): string;
}
