<?php

namespace App\Support;

use App\Domain\Fx\FxQuote;
use App\Domain\Fx\TransactionConverter;
use App\Domain\Money\Amount;
use App\Domain\Money\AmountOutOfRange;
use App\Domain\Money\SupportedCurrencies;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Saves manual transactions from validated input (M2/4):
 * - the currency is the account's (§2);
 * - status from the date: after today (users.timezone) → planned, otherwise confirmed (M2/4 decision);
 * - FX at save time (§2): BNR by the selection rule, or the manual rate, which is kept until replaced;
 * - transfers: the received amount is the given one, the same amount for the same currency, or the BNR
 *   conversion (M2/4 decision);
 * - pending conversions are retried lazily when read (§2).
 */
final class TransactionWriter
{
    public function __construct(private readonly TransactionConverter $converter) {}

    /**
     * @param  array<string, mixed>  $data  validated StoreTransactionRequest data
     */
    public function create(User $user, array $data): Transaction
    {
        $transaction = new Transaction;
        $transaction->user_id = $user->id;
        $transaction->kind = $data['kind'];
        $transaction->source = 'manual';

        return $this->save($user, $transaction, $data, array_key_exists('fx_rate', $data), array_key_exists('counter_amount_minor', $data));
    }

    /**
     * @param  array<string, mixed>  $data  validated UpdateTransactionRequest data (core fields complete)
     * @param  list<string>  $sent  the keys present in the request
     */
    public function update(User $user, Transaction $transaction, array $data, array $sent): Transaction
    {
        return $this->save($user, $transaction, $data, in_array('fx_rate', $sent, true), in_array('counter_amount_minor', $sent, true));
    }

    /**
     * Retries the conversions still pending (§2: "la următoarea citire"). BNR is asked at most once per
     * file every 30 minutes (FxService), however many transactions are pending.
     *
     * @param  iterable<Transaction>  $transactions
     */
    public function retryPending(User $user, iterable $transactions): void
    {
        /** @var array<string, FxQuote> $quotes one lookup per currency and day within a request */
        $quotes = [];

        foreach ($transactions as $transaction) {
            if ($transaction->fx_status !== FxQuote::STATUS_PENDING || $transaction->fx_source !== FxQuote::SOURCE_BNR) {
                continue;
            }

            $day = $transaction->occurred_on->toDateString();
            $quote = $quotes[$transaction->currency.'|'.$day]
                ??= $this->converter->quote($transaction->currency, $day, $user->timezone);
            if ($quote->isPending() && $quote->rate === $transaction->fx_rate) {
                continue;
            }

            $this->applyQuote($transaction, $quote);
            $transaction->save();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(User $user, Transaction $transaction, array $data, bool $rateSent, bool $counterSent): Transaction
    {
        $account = $user->accounts()->findOrFail((string) $data['account_id']);
        $occurredOn = (string) $data['occurred_on'];
        $amount = Amount::ofMinor((int) $data['amount_minor'], $account->currency);

        // Inputs that decide a computed received amount; compared before they are overwritten.
        $moved = ! $transaction->exists
            || $transaction->occurred_on->toDateString() !== $occurredOn
            || $transaction->amount_minor !== $amount->minor()
            || $transaction->account_id !== $account->id
            || $transaction->counter_account_id !== ($data['counter_account_id'] ?? null);

        $manualRate = $this->manualRate($transaction, $account, $data, $rateSent);

        $transaction->account_id = $account->id;
        $transaction->category_id = $transaction->isTransfer() ? null : $data['category_id'];
        $transaction->occurred_on = Carbon::parse($occurredOn);
        $transaction->amount = $amount;
        $transaction->fill(array_intersect_key($data, array_flip(['description', 'merchant', 'notes'])));

        if ($transaction->source === 'manual' && $transaction->status !== 'skipped') {
            $today = CarbonImmutable::now($user->timezone)->toDateString();
            $transaction->status = $occurredOn > $today ? 'planned' : 'confirmed';
        }

        $quote = $this->converter->quote($account->currency, $occurredOn, $user->timezone, $manualRate);

        try {
            $this->applyQuote($transaction, $quote);

            if ($transaction->isTransfer()) {
                $this->applyCounter($user, $transaction, $quote, $data, $counterSent, $moved);
            } else {
                $transaction->counter_account_id = null;
                $transaction->counter_amount_minor = null;
            }
        } catch (AmountOutOfRange) {
            // A huge amount at a huge (manual) rate does not fit in 64 bits: a 422, never a 500.
            throw ValidationException::withMessages(['amount_minor' => __('resources.transactions.amount_out_of_range')]);
        }

        $transaction->save();

        return $transaction;
    }

    /**
     * The manual rate to keep or set: the one sent (null = back to BNR), else the current one while the
     * account stays in the same foreign currency.
     *
     * @param  array<string, mixed>  $data
     */
    private function manualRate(Transaction $transaction, Account $account, array $data, bool $rateSent): ?string
    {
        if ($account->currency === SupportedCurrencies::BASE) {
            return null;
        }

        if ($rateSent) {
            $rate = $data['fx_rate'] ?? null;

            return is_string($rate) && $rate !== '' ? $rate : null;
        }

        $keeps = $transaction->exists
            && $transaction->fx_source === FxQuote::SOURCE_MANUAL
            && $transaction->currency === $account->currency;

        return $keeps ? $transaction->fx_rate : null;
    }

    private function applyQuote(Transaction $transaction, FxQuote $quote): void
    {
        $transaction->fx_rate = $quote->rate;
        $transaction->fx_rate_date = $quote->rateDate === null ? null : Carbon::parse($quote->rateDate->toDateString());
        $transaction->fx_source = $quote->source;
        $transaction->fx_status = $quote->status;
        $transaction->fx_estimated = $quote->estimated;
        $transaction->amount_base_minor = $quote->toBase($transaction->amount)?->minor();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyCounter(User $user, Transaction $transaction, FxQuote $from, array $data, bool $counterSent, bool $moved): void
    {
        $counter = $user->accounts()->findOrFail((string) $data['counter_account_id']);
        $transaction->counter_account_id = $counter->id;

        $given = $counterSent ? ($data['counter_amount_minor'] ?? null) : null;

        if ($counter->currency === $transaction->currency) {
            $transaction->counter_amount_minor = $transaction->amount_minor;
        } elseif ($given !== null) {
            $transaction->counter_amount_minor = (int) $given;
        } elseif (! $counterSent && ! $moved && $transaction->counter_amount_minor !== null) {
            // Nothing that decides the received amount changed: keep it (it may have been typed by the user).
        } else {
            $to = $this->converter->quote($counter->currency, $transaction->occurred_on->toDateString(), $user->timezone);
            // Only final BNR rates: a pending quote carries an old rate, and the received amount is never
            // retried (it may be typed by the user), so the user types it instead.
            $received = $from->isPending() || $to->isPending()
                ? null
                : TransactionConverter::counterAmount($transaction->amount, $from, $to);

            if ($received === null || ! $received->isPositive()) {
                throw ValidationException::withMessages([
                    'counter_amount_minor' => __('resources.transactions.counter_amount_unavailable'),
                ]);
            }

            $transaction->counter_amount_minor = $received->minor();
        }
    }
}
