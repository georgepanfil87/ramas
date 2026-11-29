<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Multi-tenant base for every user-owned model (CLAUDE.md §4: no query without user scoping).
 *
 * - Global scope, fail-closed: with an authenticated user, queries only see that user's rows;
 *   without one (console, jobs, unauthenticated routes) they see nothing. System code asks for a
 *   user's data explicitly with `forUser($user)`.
 * - On create, `user_id` is the authenticated user; a different `user_id` is refused.
 * - `user_id` never changes after creation.
 *
 * Endpoints still load resources through the user (`$request->user()->accounts()->findOrFail($id)`,
 * skill api-endpoint): this scope is the safety net, not the main mechanism. It covers Eloquent
 * queries on the model only, not `DB::table()` or joined tables.
 *
 * Models combine it with HasUlids: public IDs are ULIDs.
 *
 * @mixin Model
 *
 * @property string $user_id
 */
trait BelongsToUser
{
    public static function bootBelongsToUser(): void
    {
        static::addGlobalScope('user', function (Builder $builder): void {
            $userId = Auth::id();

            if ($userId === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where($builder->qualifyColumn('user_id'), $userId);
        });

        static::creating(function (Model $model): void {
            $userId = Auth::id();

            if ($userId === null) {
                if ($model->getAttribute('user_id') === null) {
                    throw new LogicException($model::class.': user_id is required outside an authenticated request.');
                }

                return;
            }

            $given = $model->getAttribute('user_id');
            if ($given !== null && $given !== $userId) {
                throw new LogicException($model::class.': cannot create a record for another user.');
            }

            $model->setAttribute('user_id', $userId);
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('user_id')) {
                throw new LogicException($model::class.': user_id cannot change.');
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Explicit scoping for system contexts (console, jobs) where no user is authenticated.
     * Do not use it inside a request to read another user's data.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->withoutGlobalScope('user')->where($query->qualifyColumn('user_id'), $user->getKey());
    }
}
