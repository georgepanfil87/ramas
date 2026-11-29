<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy for user-owned models (BelongsToUser). Another user's resource answers 404, not 403:
 * the API never confirms that it exists (skill api-endpoint). Module policies extend this class.
 */
abstract class OwnedByUserPolicy
{
    public function view(User $user, Model $model): Response
    {
        return $this->owns($user, $model);
    }

    public function update(User $user, Model $model): Response
    {
        return $this->owns($user, $model);
    }

    public function delete(User $user, Model $model): Response
    {
        return $this->owns($user, $model);
    }

    protected function owns(User $user, Model $model): Response
    {
        return $model->getAttribute('user_id') === $user->getKey()
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
