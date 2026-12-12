<?php

namespace App\Domain\Fx;

use Carbon\CarbonImmutable;

/**
 * The latest BNR rate per currency (today's, by the selection rule), asked once per currency within a
 * request. Used to show balances in RON (module M2, step 6: "în RON, la ultimul curs").
 */
final class LatestRates
{
    /** @var array<string, FxQuote> */
    private array $quotes = [];

    public function __construct(private readonly FxService $fx) {}

    public function quote(string $currency, string $userTimezone): FxQuote
    {
        return $this->quotes[$currency] ??= $this->fx->rateFor(
            $currency,
            CarbonImmutable::now($userTimezone)->toDateString(),
            $userTimezone,
        );
    }
}
