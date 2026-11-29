<?php

namespace App\Domain\Fx;

use App\Domain\Money\Amount;
use App\Domain\Money\SupportedCurrencies;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The rate to use for a transaction (docs/domeniu.md §2), i.e. the values of its fx_* columns:
 * `fx_rate`, `fx_rate_date`, `fx_source` (bnr | manual), `fx_status` (ok | pending), `fx_estimated`.
 *
 * A pending quote may still carry the last known rate (or none at all): amount_base_minor is then
 * computed with it, or left null.
 */
final class FxQuote
{
    public const SOURCE_BNR = 'bnr';

    public const SOURCE_MANUAL = 'manual';

    public const STATUS_OK = 'ok';

    public const STATUS_PENDING = 'pending';

    private function __construct(
        public readonly string $currency,
        public readonly ?string $rate,
        public readonly ?CarbonImmutable $rateDate,
        public readonly string $source,
        public readonly string $status,
        public readonly bool $estimated,
    ) {}

    /** RON: rate 1, source bnr, amount_base_minor = amount_minor (§2). */
    public static function base(CarbonImmutable $date): self
    {
        return new self(SupportedCurrencies::BASE, '1', $date, self::SOURCE_BNR, self::STATUS_OK, false);
    }

    public static function bnr(string $currency, string $rate, CarbonImmutable $rateDate, bool $estimated): self
    {
        return new self($currency, $rate, $rateDate, self::SOURCE_BNR, self::STATUS_OK, $estimated);
    }

    /** BNR unreachable: the last known rate, if any; retried lazily on the next read. */
    public static function pending(
        string $currency,
        ?string $lastKnownRate,
        ?CarbonImmutable $lastKnownDate,
        bool $estimated = false,
    ): self {
        return new self($currency, $lastKnownRate, $lastKnownDate, self::SOURCE_BNR, self::STATUS_PENDING, $estimated);
    }

    /**
     * A rate typed by the user: never overwritten by BNR (§2). Positive, at most 8 decimals (decimal(18,8)).
     */
    public static function manual(string $currency, string $rate, CarbonImmutable $date): self
    {
        try {
            $decimal = BigDecimal::of(trim($rate));
        } catch (MathException) {
            throw new InvalidArgumentException('The manual exchange rate must be a number.');
        }

        if ($decimal->isNegativeOrZero() || $decimal->getScale() > BnrXmlParser::SCALE) {
            throw new InvalidArgumentException('The manual exchange rate must be positive, with at most 8 decimals.');
        }

        return new self(
            strtoupper($currency),
            (string) $decimal->toScale(BnrXmlParser::SCALE),
            $date,
            self::SOURCE_MANUAL,
            self::STATUS_OK,
            false,
        );
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** amount_base_minor = round_half_up(amount_minor × fx_rate), or null without any rate (§2). */
    public function toBase(Amount $amount): ?Amount
    {
        if ($amount->currency() !== $this->currency) {
            throw new InvalidArgumentException('The amount is not in the quoted currency.');
        }

        if ($this->currency === SupportedCurrencies::BASE) {
            return $amount;
        }

        return $this->rate === null ? null : $amount->convertedAt($this->rate);
    }
}
