<?php

namespace App\Domain\Money;

/**
 * Currencies an account or transaction can use (M2 decisions): RON plus the currencies published by
 * BNR with 2 decimal places. Without a BNR rate a currency could never be converted to lei (§2).
 * BNR also publishes JPY, KRW, ISK (0 decimals) and XAU, XDR (not currencies): those are excluded.
 * BGN is excluded too: Bulgaria adopted the euro in 2026, so new BGN rates are not expected (M2/2 decision).
 */
final class SupportedCurrencies
{
    public const BASE = 'RON';

    public const ALL = [
        'RON',
        'AED', 'AUD', 'BRL', 'CAD', 'CHF', 'CNY', 'CZK', 'DKK', 'EGP', 'EUR', 'GBP',
        'HKD', 'HUF', 'IDR', 'ILS', 'INR', 'MDL', 'MXN', 'MYR', 'NOK', 'NZD', 'PHP', 'PLN',
        'RSD', 'RUB', 'SEK', 'SGD', 'THB', 'TRY', 'UAH', 'USD', 'ZAR',
    ];

    public static function contains(string $currency): bool
    {
        return in_array(strtoupper($currency), self::ALL, true);
    }
}
