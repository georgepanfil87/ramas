<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Http\Resources\UserResource;
use App\Models\User;

/**
 * PATCH /api/v1/settings: the authenticated user's own settings. There is no user id in the URL,
 * so another user's settings cannot be addressed at all.
 */
class SettingsController extends Controller
{
    public function update(UpdateSettingsRequest $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{salary_day?: int, cycle_mode?: string, include_carryover?: bool, timezone?: string} $settings */
        $settings = $request->validated();

        $user->forceFill($settings)->save();

        return new UserResource($user->refresh());
    }
}
