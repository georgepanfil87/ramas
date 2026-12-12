<?php

namespace App\Http\Requests\Transactions;

use App\Models\Transaction;

/**
 * Edit a transaction (T3), partially: absent core fields keep their current values and the result is
 * validated as a whole (e.g. a new amount on a transfer still needs two different accounts).
 *
 * The kind never changes (M2/4). Absent `counter_amount_minor` / `fx_rate` keep or recompute their values
 * (TransactionWriter); `fx_rate: null` goes back to the BNR rate.
 */
class UpdateTransactionRequest extends TransactionRequest
{
    private const KEPT = ['kind', 'occurred_on', 'amount_minor', 'account_id', 'counter_account_id', 'category_id'];

    private ?Transaction $transaction = null;

    protected function existing(): ?Transaction
    {
        $id = $this->route('id');

        // Through the user: another user's transaction is a 404, before any validation (api-endpoint).
        return $this->transaction ??= $this->owner()->transactions()->findOrFail(is_string($id) ? $id : '');
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $existing = $this->existing();
        if ($existing === null) {
            return;
        }

        $current = [
            'kind' => $existing->kind,
            'occurred_on' => $existing->occurred_on->toDateString(),
            'amount_minor' => $existing->amount_minor,
            'account_id' => $existing->account_id,
            'counter_account_id' => $existing->counter_account_id,
            'category_id' => $existing->category_id,
        ];

        $this->merge(array_diff_key($current, array_flip(array_keys($this->only(self::KEPT)))));
    }
}
