<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\DefaultCategories;
use App\Support\MailDelivery;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Creates the account and sends the verification email. Does not log the user in:
 * the flow is register → verify email → log in.
 */
class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        // `terms` is validated but not stored (M1 step 5 decision).
        /** @var array{name: string, email: string, password: string} $data */
        $data = $request->safe()->only(['name', 'email', 'password']);

        // The user and the default categories (docs/domeniu.md §3) exist together or not at all.
        $user = DB::transaction(function () use ($data): User {
            $user = User::create($data);
            DefaultCategories::createFor($user);

            return $user;
        });

        // The account exists even if the verification email cannot be sent now: A3 offers a resend.
        MailDelivery::attempt(fn () => event(new Registered($user)));

        return new JsonResponse(['message' => __('auth.registered')], 201);
    }
}
