<?php

namespace App\Domain\Fx;

use App\Domain\Money\Amount;
use App\Domain\Money\AmountOutOfRange;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;

/**
 * The FX side of saving a transaction (docs/domeniu.md §2):
 * - the quote for its fx_* columns: BNR by the selection rule, or the rate typed by the user;
 * - amount_base_minor = round_half_up(amount_minor × fx_rate);
 * - the default received amount of a transfer between currencies (M2/4 decision): converted with the
 *   BNR rates of the transfer date, through RON, rounded HALF_UP once.
 */
final class TransactionConverter
{
    public function __construct(private readonly FxService $fx) {}

    /**
     * @param  string|null  $manualRate  a rate typed by the user (fx_source = manual), never overwritten
     */
    public function quote(string $currency, CarbonImmutable|string $occurredOn, string $userTimezone, ?string $manualRate = null): FxQuote
    {
        if ($manualRate !== null) {
            $date = $occurredOn instanceof CarbonImmutable ? $occurredOn : CarbonImmutable::parse($occurredOn);

            return FxQuote::manual($currency, $manualRate, $date->startOfDay());
        }

        return $this->fx->rateFor($currency, $occurredOn, $userTimezone);
    }

    /**
     * The amount received by a transfer in `$toCurrency`, at the given quotes (rates for 1 unit, in lei).
     * Null when either side has no rate at all (pending without a known rate).
     */
    public static function counterAmount(Amount $sent, FxQuote $from, FxQuote $to): ?Amount
    {
        if ($sent->currency() === $to->currency) {
            return $sent;
        }

        if ($from->rate === null || $to->rate === null) {
            return null;
        }

        try {
            $minor = BigDecimal::of($sent->minor())
                ->multipliedBy($from->rate)
                ->dividedBy($to->rate, 0, RoundingMode::HalfUp)
                ->toInt();
        } catch (MathException $e) {
            throw AmountOutOfRange::create($e);
        }

        return Amount::ofMinor($minor, $to->currency);
    }
}
