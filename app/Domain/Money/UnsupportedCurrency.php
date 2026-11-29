<?php

namespace App\Domain\Money;

use InvalidArgumentException;

/**
 * Only RON and the BNR currencies with 2 decimal places are supported (M2 steps 1–2, SupportedCurrencies):
 * amounts are integer minor units with 2 digits (docs/domeniu.md §1) convertible at a BNR rate (§2).
 */
final class UnsupportedCurrency extends InvalidArgumentException
{
    public static function code(string $currency): self
    {
        // The code comes from input: echo it only when it looks like an ISO code (no log injection).
        return new self(preg_match('/^[A-Za-z]{3}$/', $currency) === 1
            ? 'Unsupported currency: '.strtoupper($currency).'.'
            : 'Unsupported currency.');
    }
}
