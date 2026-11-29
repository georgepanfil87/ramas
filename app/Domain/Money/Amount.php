<?php

namespace App\Domain\Money;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Brick\Money\Currency;
use Brick\Money\Exception\UnknownCurrencyException;
use Brick\Money\Money;
use InvalidArgumentException;
use JsonSerializable;

/**
 * A sum of money as integer minor units + ISO currency (docs/domeniu.md §1), backed by brick/money.
 *
 * - Amounts enter and leave only as `int` minor units; exchange rates as numeric strings.
 * - Every rounding is HALF_UP.
 * - Stored amounts are positive (the direction comes from `kind`); computed values such as
 *   "Disponibil" may be negative, so the value object allows any sign.
 */
final class Amount implements JsonSerializable
{
    public const BASE_CURRENCY = 'RON';

    private function __construct(private readonly Money $money) {}

    public static function ofMinor(int $minor, string $currency): self
    {
        return new self(Money::ofMinor($minor, self::resolveCurrency($currency)));
    }

    public static function zero(string $currency = self::BASE_CURRENCY): self
    {
        return self::ofMinor(0, $currency);
    }

    /** Supported: RON and the BNR currencies with 2 decimal places (SupportedCurrencies). */
    public static function isSupportedCurrency(string $currency): bool
    {
        try {
            self::resolveCurrency($currency);

            return true;
        } catch (UnsupportedCurrency) {
            return false;
        }
    }

    public function minor(): int
    {
        try {
            return $this->money->getMinorAmount()->toInt();
        } catch (MathException $e) {
            throw AmountOutOfRange::create($e);
        }
    }

    public function currency(): string
    {
        return $this->money->getCurrency()->getCurrencyCode();
    }

    public function plus(self $other): self
    {
        return new self($this->money->plus($other->money));
    }

    public function minus(self $other): self
    {
        return new self($this->money->minus($other->money));
    }

    /**
     * Converts with a rate given as a decimal string (e.g. "4.9750", stored as decimal(18,8)):
     * round_half_up(amount_minor × rate), docs/domeniu.md §2.
     */
    public function convertedAt(string $rate, string $toCurrency = self::BASE_CURRENCY): self
    {
        $decimalRate = BigDecimal::of($rate);
        if ($decimalRate->isNegativeOrZero()) {
            throw new InvalidArgumentException('The exchange rate must be positive.');
        }

        $converted = BigDecimal::of($this->minor())
            ->multipliedBy($decimalRate)
            ->toScale(0, RoundingMode::HalfUp);

        try {
            $minor = $converted->toInt();
        } catch (MathException $e) {
            throw AmountOutOfRange::create($e);
        }

        return self::ofMinor($minor, $toCurrency);
    }

    public function isPositive(): bool
    {
        return $this->money->isPositive();
    }

    public function isZero(): bool
    {
        return $this->money->isZero();
    }

    public function isNegative(): bool
    {
        return $this->money->isNegative();
    }

    public function equals(self $other): bool
    {
        return $this->currency() === $other->currency() && $this->minor() === $other->minor();
    }

    public function formatted(): string
    {
        return MoneyFormatter::format($this);
    }

    /**
     * API shape (docs/domeniu.md §1): { "amount_minor": 123456, "currency": "RON", "formatted": "1.234,56 lei" }.
     *
     * @return array{amount_minor: int, currency: string, formatted: string}
     */
    public function toArray(): array
    {
        return [
            'amount_minor' => $this->minor(),
            'currency' => $this->currency(),
            'formatted' => $this->formatted(),
        ];
    }

    /**
     * @return array{amount_minor: int, currency: string, formatted: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function resolveCurrency(string $code): Currency
    {
        try {
            $currency = Currency::of(strtoupper($code));
        } catch (UnknownCurrencyException) {
            throw UnsupportedCurrency::code($code);
        }

        if ($currency->getDefaultFractionDigits() !== 2 || ! SupportedCurrencies::contains($code)) {
            throw UnsupportedCurrency::code($code);
        }

        return $currency;
    }
}
