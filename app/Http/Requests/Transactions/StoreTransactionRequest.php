<?php

namespace App\Http\Requests\Transactions;

use App\Models\Transaction;

/** New transaction (T2, T4): every field of the shared rules (TransactionRequest). */
class StoreTransactionRequest extends TransactionRequest
{
    protected function existing(): ?Transaction
    {
        return null;
    }
}
