<?php

namespace App\Http\Resources;

use App\Domain\Money\Amount;
use App\Domain\Money\SupportedCurrencies;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A transaction for T1/T3: amounts in the API money shape (docs/domeniu.md §1), the RON equivalent and
 * the rate used (§2), and short references to its account(s) and category. No internal links
 * (user, import batch, hashes).
 *
 * @mixin Transaction
 */
class TransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $counterAccount = $this->counterAccount;

        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'status' => $this->status,
            'source' => $this->source,
            'occurred_on' => $this->occurred_on->toDateString(),
            'amount' => $this->amount->toArray(),
            'counter_amount' => $counterAccount === null || $this->counter_amount_minor === null
                ? null
                : Amount::ofMinor($this->counter_amount_minor, $counterAccount->currency)->toArray(),
            'amount_base' => $this->amount_base_minor === null
                ? null
                : Amount::ofMinor($this->amount_base_minor, SupportedCurrencies::BASE)->toArray(),
            'fx' => [
                'rate' => $this->fx_rate,
                'rate_date' => $this->fx_rate_date?->toDateString(),
                'source' => $this->fx_source,
                'status' => $this->fx_status,
                'estimated' => $this->fx_estimated,
            ],
            'account' => self::account($this->account),
            'counter_account' => $counterAccount === null ? null : self::account($counterAccount),
            'category' => $this->category === null ? null : [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'kind' => $this->category->kind,
                'icon' => $this->category->icon,
                'color' => $this->category->color,
                'archived' => $this->category->archived_at !== null,
            ],
            'description' => $this->description,
            'merchant' => $this->merchant,
            'notes' => $this->notes,
            'installment_number' => $this->installment_number,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }

    /**
     * @return array{id: string, name: string, currency: string, archived: bool}
     */
    private static function account(Account $account): array
    {
        return [
            'id' => $account->id,
            'name' => $account->name,
            'currency' => $account->currency,
            'archived' => $account->archived_at !== null,
        ];
    }
}
