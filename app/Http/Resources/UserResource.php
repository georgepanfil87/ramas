<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'base_currency' => $this->base_currency,
            'salary_day' => $this->salary_day,
            'cycle_mode' => $this->cycle_mode,
            'include_carryover' => $this->include_carryover,
            'timezone' => $this->timezone,
            'onboarded_at' => $this->onboarded_at?->toIso8601String(),
        ];
    }
}
