<?php

namespace App\Http\Resources;

use App\Models\Account;
use App\Support\ResourceUsage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Account
 */
class AccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasTransactions = ResourceUsage::accountHasTransactions($this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'currency' => $this->currency,
            'opening_balance' => $this->opening_balance->toArray(),
            // M2/6: opening balance + confirmed flows after opening_date (AccountBalances), and its RON
            // equivalent at the latest BNR rate (null for RON accounts' rate, or without any rate).
            'balance' => ($this->currentBalance ?? $this->opening_balance)->toArray(),
            'balance_base' => $this->currentBalanceBase?->toArray(),
            'balance_fx' => $this->currentBalanceQuote === null ? null : [
                'rate' => $this->currentBalanceQuote->rate,
                'rate_date' => $this->currentBalanceQuote->rateDate?->toDateString(),
                'status' => $this->currentBalanceQuote->status,
            ],
            'opening_date' => $this->opening_date->toDateString(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'currency_locked' => $hasTransactions,
            'deletable' => ! ResourceUsage::accountIsUsed($this->resource),
        ];
    }
}
