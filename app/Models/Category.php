<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A transaction category (docs/domeniu.md §3): flat list, income or expense, archived instead of deleted
 * once used.
 *
 * @property string $id
 * @property string $user_id
 * @property string $name
 * @property string $kind income | expense
 * @property string $icon lucide icon name (App\Support\CategoryAppearance::ICONS)
 * @property string $color #RRGGBB (App\Support\CategoryAppearance::COLORS)
 * @property Carbon|null $archived_at
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use BelongsToUser, HasFactory, HasUlids;

    public const KINDS = ['income', 'expense'];

    protected $fillable = ['name', 'kind', 'icon', 'color'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
