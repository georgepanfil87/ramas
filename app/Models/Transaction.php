<?php

namespace App\Models;

use App\Domain\Money\Amount;
use App\Domain\Money\MoneyCast;
use App\Models\Concerns\BelongsToUser;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An income, expense or transfer (docs/domeniu.md §2, §3). Amounts are positive minor units; the
 * direction comes from `kind`.
 *
 * @property string $id
 * @property string $user_id
 * @property string $account_id
 * @property string|null $counter_account_id
 * @property string|null $category_id
 * @property string $kind income | expense | transfer
 * @property Carbon $occurred_on
 * @property int $amount_minor
 * @property string $currency the account's currency
 * @property Amount $amount
 * @property int|null $counter_amount_minor in the destination account's currency (transfers)
 * @property string|null $fx_rate decimal(18,8) as a string, for 1 unit of `currency`
 * @property Carbon|null $fx_rate_date
 * @property string $fx_source bnr | manual
 * @property string $fx_status ok | pending
 * @property bool $fx_estimated
 * @property int|null $amount_base_minor RON
 * @property string $status planned | confirmed | skipped
 * @property string $source manual | recurring | installment | csv_import | receipt
 * @property int|null $installment_number
 * @property string|null $description
 * @property string|null $merchant
 * @property string|null $notes
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Account $account
 * @property-read Account|null $counterAccount
 * @property-read Category|null $category
 */
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use BelongsToUser, HasFactory, HasUlids;

    public const KINDS = ['income', 'expense', 'transfer'];

    public const STATUSES = ['planned', 'confirmed', 'skipped'];

    public const SOURCES = ['manual', 'recurring', 'installment', 'csv_import', 'receipt'];

    /** Only the free texts: references, amounts and FX are set explicitly (TransactionWriter). */
    protected $fillable = ['description', 'merchant', 'notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_on' => 'date',
            'amount_minor' => 'integer',
            'amount' => MoneyCast::class.':amount_minor,currency',
            'counter_amount_minor' => 'integer',
            'fx_rate' => 'decimal:8',
            'fx_rate_date' => 'date',
            'fx_estimated' => 'boolean',
            'amount_base_minor' => 'integer',
            'installment_number' => 'integer',
        ];
    }

    public function isTransfer(): bool
    {
        return $this->kind === 'transfer';
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'counter_account_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
