<?php

namespace App\Models;

use App\Domain\Fx\FxQuote;
use App\Domain\Money\Amount;
use App\Domain\Money\MoneyCast;
use App\Models\Concerns\BelongsToUser;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A money account (docs/domeniu.md §3).
 *
 * @property string $id
 * @property string $user_id
 * @property string $name
 * @property string $type cash | current | credit_card | savings
 * @property string $currency
 * @property int $opening_balance_minor
 * @property Amount $opening_balance
 * @property Carbon $opening_date
 * @property Carbon|null $archived_at
 */
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use BelongsToUser, HasFactory, HasUlids;

    public const TYPES = ['cash', 'current', 'credit_card', 'savings'];

    /**
     * Computed for responses (AccountController::withBalances), never stored: the balance in the account's
     * currency, its RON equivalent at the latest rate, and that rate.
     */
    public ?Amount $currentBalance = null;

    public ?Amount $currentBalanceBase = null;

    public ?FxQuote $currentBalanceQuote = null;

    /** The balance and its date are set explicitly at creation, never mass-assigned. */
    protected $fillable = ['name', 'type'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_balance_minor' => 'integer',
            'opening_balance' => MoneyCast::class.':opening_balance_minor,currency',
            'opening_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Selectors (e.g. the add-transaction form) only offer active accounts; history keeps archived ones.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
