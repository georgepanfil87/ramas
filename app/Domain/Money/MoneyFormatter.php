<?php

namespace App\Domain\Money;

/**
 * The `formatted` string of the API. Reproduces exactly what the frontend gets from
 * Intl.NumberFormat('ro-RO', { style: 'currency', currencyDisplay: 'narrowSymbol' }) — "1.234,56 lei",
 * "-49,99 €" — without ext-intl (not in the production image). Parity is tested against the same
 * cases in tests/Fixtures/money-format-cases.json (Pest and Vitest).
 */
final class MoneyFormatter
{
    /** U+00A0, the separator Intl puts between the number and the currency. */
    private const NBSP = "\u{00A0}";

    /**
     * Intl ro-RO narrow symbols for supported currencies; a currency missing here is shown by its ISO code
     * (e.g. CHF, AED, MDL). RON shows as "lei" (docs/domeniu.md §1).
     */
    private const SYMBOLS = [
        'RON' => 'lei',
        'EUR' => '€',
        'USD' => '$',
        'GBP' => '£',
        'AUD' => '$',
        'CAD' => '$',
        'NZD' => '$',
        'HKD' => '$',
        'SGD' => '$',
        'MXN' => '$',
        'BRL' => 'R$',
        'CNY' => '¥',
        'CZK' => 'Kč',
        'DKK' => 'kr',
        'NOK' => 'kr',
        'SEK' => 'kr',
        'EGP' => 'E£',
        'HUF' => 'Ft',
        'IDR' => 'Rp',
        'ILS' => '₪',
        'INR' => '₹',
        'MYR' => 'RM',
        'PHP' => '₱',
        'PLN' => 'zł',
        'RUB' => '₽',
        'THB' => '฿',
        'TRY' => '₺',
        'UAH' => '₴',
        'ZAR' => 'R',
    ];

    public static function format(Amount $amount): string
    {
        return self::number($amount->minor()).self::NBSP.self::symbol($amount->currency());
    }

    /** 123456 → "1.234,56"; -4999 → "-49,99" (ro-RO: "." for thousands, "," for decimals). */
    public static function number(int $minor): string
    {
        $digits = ltrim((string) $minor, '-');
        $digits = str_pad($digits, 3, '0', STR_PAD_LEFT);

        $integer = substr($digits, 0, -2);
        $fraction = substr($digits, -2);
        $grouped = strrev(implode('.', str_split(strrev($integer), 3)));

        return ($minor < 0 ? '-' : '').$grouped.','.$fraction;
    }

    public static function symbol(string $currency): string
    {
        return self::SYMBOLS[$currency] ?? $currency;
    }
}
