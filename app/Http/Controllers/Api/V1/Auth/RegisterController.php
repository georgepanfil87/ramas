<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\MailDelivery;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;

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

        $user = User::create($data);

        // The account exists even if the verification email cannot be sent now: A3 offers a resend.
        MailDelivery::attempt(fn () => event(new Registered($user)));

        return new JsonResponse(['message' => __('auth.registered')], 201);
    }
}
