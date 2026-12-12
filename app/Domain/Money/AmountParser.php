<?php

namespace App\Domain\Money;

/**
 * Parses an amount typed in Romanian or plain notation into minor units: the PHP twin of `parseToMinor`
 * in resources/js/lib/money.ts (docs/domeniu.md §1, M2/1 decisions). Used where the server reads free
 * text, e.g. the transaction search ("Caută comerciant, notă, sumă", M2/4).
 *
 * Accepted: `1234,56`, `1.234,56`, `1 234,56`, `1234.56`, `1234`, `1.234` (= 1.234,00), `0,50`.
 * Rejected (null): more than 2 decimals, signs, zero, text, mixed or misplaced separators, empty input.
 * Pure string handling, integers only.
 */
final class AmountParser
{
    private const MAX_INTEGER_DIGITS = 13;

    private const MAX_INPUT_LENGTH = 32;

    public static function toMinor(string $input): ?int
    {
        $s = trim($input);
        if ($s === '' || strlen($s) > self::MAX_INPUT_LENGTH || preg_match('/^[\d., ]+$/', $s) !== 1) {
            return null;
        }

        $comma = strpos($s, ',');
        $fraction = '';

        if ($comma !== false) {
            // Comma = decimal separator; "." or space may group thousands in the integer part.
            if (strpos($s, ',', $comma + 1) !== false) {
                return null;
            }
            $integer = substr($s, 0, $comma);
            $fraction = substr($s, $comma + 1);
            if (preg_match('/^\d{1,2}$/', $fraction) !== 1 || ! self::isGroupedInteger($integer)) {
                return null;
            }
        } elseif (preg_match('/\.\d{1,2}$/', $s) === 1 && substr_count($s, '.') === 1) {
            // A single dot followed by 1–2 digits = decimal point (1234.56). No grouping allowed then.
            [$integer, $fraction] = explode('.', $s);
            if (preg_match('/^\d+$/', $integer) !== 1) {
                return null;
            }
        } else {
            // No decimals: dots or spaces can only be thousands separators (1.234, 12.345, 1 234 567).
            $integer = $s;
            if (! self::isGroupedInteger($integer)) {
                return null;
            }
        }

        $digits = ltrim(str_replace(['.', ' '], '', $integer), '0');
        if (strlen($digits) > self::MAX_INTEGER_DIGITS) {
            return null;
        }

        $minor = (int) ($digits === '' ? '0' : $digits) * 100 + (int) str_pad($fraction, 2, '0');

        return $minor > 0 ? $minor : null;
    }

    /** "1234", "1.234", "1 234 567": digits, optionally grouped by 3 with one kind of separator. */
    private static function isGroupedInteger(string $value): bool
    {
        if (preg_match('/^\d+$/', $value) === 1) {
            return true;
        }

        if (preg_match('/[. ]/', $value, $match) !== 1) {
            return false;
        }

        $groups = explode($match[0], $value);

        return count($groups) > 1
            && preg_match('/^\d{1,3}$/', $groups[0]) === 1
            && array_reduce(array_slice($groups, 1), fn (bool $ok, string $group) => $ok && preg_match('/^\d{3}$/', $group) === 1, true);
    }
}
