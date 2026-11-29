<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A BNR reference rate for 1 unit of `currency`, in lei (docs/domeniu.md §2). Global, not user-owned.
 *
 * @property int $id
 * @property string $currency
 * @property Carbon $rate_date
 * @property string $rate decimal(18,8) kept as a string: never converted to a binary fraction
 * @property string $source
 */
class FxRate extends Model
{
    protected $fillable = ['currency', 'rate_date', 'rate', 'source'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_date' => 'date',
            'rate' => 'decimal:8',
        ];
    }
}
