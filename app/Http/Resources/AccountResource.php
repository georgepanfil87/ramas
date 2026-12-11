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
            // Until M2/6 the balance is the opening balance: there are no transactions yet.
            'opening_balance' => $this->opening_balance->toArray(),
            'opening_date' => $this->opening_date->toDateString(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'currency_locked' => $hasTransactions,
            'deletable' => ! ResourceUsage::accountIsUsed($this->resource),
        ];
    }
}
