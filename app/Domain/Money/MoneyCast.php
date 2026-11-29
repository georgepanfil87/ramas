<?php

namespace App\Domain\Money;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Eloquent cast for an `*_minor` column paired with a currency column (docs/domeniu.md §1).
 *
 * Usage on a model attribute named after the pair, e.g.
 *     'amount' => MoneyCast::class.':amount_minor,currency'
 * reads `amount_minor` + `currency` as an Amount and writes them back; the minor column stays a bigint.
 *
 * Only for pairs with their own currency column: `set()` also writes that column. Do not use it for
 * `amount_base_minor` (always RON, no currency column, docs/domeniu.md §2): that one needs a fixed-currency cast.
 *
 * @implements CastsAttributes<Amount|null, mixed>
 */
final class MoneyCast implements CastsAttributes
{
    public function __construct(
        private readonly string $minorColumn,
        private readonly string $currencyColumn = 'currency',
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Amount
    {
        $minor = $attributes[$this->minorColumn] ?? null;
        $currency = $attributes[$this->currencyColumn] ?? null;

        if ($minor === null || $currency === null) {
            return null;
        }

        // Exact integer only: a numeric string beyond int64 is refused, never saturated to PHP_INT_MAX.
        $value = is_int($minor) ? $minor : filter_var($minor, FILTER_VALIDATE_INT);
        if (! is_int($value)) {
            throw new InvalidArgumentException("{$this->minorColumn} must be an integer number of minor units.");
        }

        return Amount::ofMinor($value, (string) $currency);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, int|string|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [$this->minorColumn => null];
        }

        if (! $value instanceof Amount) {
            throw new InvalidArgumentException("{$key} must be set with an ".Amount::class.'.');
        }

        return [
            $this->minorColumn => $value->minor(),
            $this->currencyColumn => $value->currency(),
        ];
    }
}
