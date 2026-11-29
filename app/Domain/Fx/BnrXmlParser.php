<?php

namespace App\Domain\Fx;

use App\Domain\Money\SupportedCurrencies;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use SimpleXMLElement;

/**
 * Parses a BNR rates file (10 days or a whole year) into rates for 1 unit, in lei:
 *
 *   <Cube date="2027-01-05"><Rate currency="EUR">4.9750</Rate><Rate currency="HUF" multiplier="100">1.2740</Rate></Cube>
 *
 * `multiplier` is applied here (docs/domeniu.md §2): HUF 1.2740 per 100 → 0.01274000 per 1.
 * Only supported currencies are kept (SupportedCurrencies). Rates keep 8 decimals, rounded HALF_UP.
 */
final class BnrXmlParser
{
    public const SCALE = 8;

    /** decimal(18,8): at most 10 integer digits. */
    private const MAX_RATE = '10000000000';

    /**
     * @param  string|null  $notAfter  Y-m-d; days published after it (a source error) are ignored
     * @return list<array{currency: string, rate_date: string, rate: string}>
     *
     * @throws BnrUnavailable when the document is not a readable BNR file
     */
    public function parse(string $xml, ?string $notAfter = null): array
    {
        // BNR files never declare a DTD: refuse any (no entity expansion, no external references).
        if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw BnrUnavailable::because('unexpected DTD in file');
        }

        $previous = libxml_use_internal_errors(true);
        try {
            // LIBXML_NONET: never fetch anything referenced by the document.
            $document = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if ($document === false) {
            throw BnrUnavailable::because('invalid XML');
        }

        $rates = [];
        foreach ($document->xpath('//*[local-name()="Cube"]') ?: [] as $cube) {
            $date = (string) $cube['date'];
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw BnrUnavailable::because('invalid date in rates file');
            }

            if ($notAfter !== null && $date > $notAfter) {
                continue;
            }

            foreach ($cube->children() as $rate) {
                $currency = strtoupper((string) $rate['currency']);
                if ($currency === SupportedCurrencies::BASE || ! SupportedCurrencies::contains($currency)) {
                    continue;
                }

                $rates[] = [
                    'currency' => $currency,
                    'rate_date' => $date,
                    'rate' => $this->ratePerUnit((string) $rate, (string) ($rate['multiplier'] ?? '1')),
                ];
            }
        }

        if ($rates === []) {
            throw BnrUnavailable::because('no rates in file');
        }

        return $rates;
    }

    private function ratePerUnit(string $value, string $multiplier): string
    {
        try {
            $rate = BigDecimal::of(trim($value));
            $units = BigDecimal::of(trim($multiplier));
        } catch (MathException $e) {
            throw BnrUnavailable::because('invalid rate in file', $e);
        }

        if ($rate->isNegativeOrZero() || $units->isNegativeOrZero()) {
            throw BnrUnavailable::because('invalid rate in file');
        }

        $perUnit = $rate->dividedBy($units, self::SCALE, RoundingMode::HalfUp);
        if ($perUnit->isZero() || $perUnit->isGreaterThanOrEqualTo(self::MAX_RATE)) {
            throw BnrUnavailable::because('rate out of range in file');
        }

        return (string) $perUnit;
    }
}
