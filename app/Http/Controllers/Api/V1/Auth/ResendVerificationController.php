<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailRequest;
use App\Models\User;
use App\Support\MailDelivery;
use Illuminate\Http\JsonResponse;

/**
 * Public (the user is not logged in after registering). The answer is the same whether
 * or not an unverified account exists, so it does not reveal registered emails.
 */
class ResendVerificationController extends Controller
{
    public function __invoke(EmailRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if ($user !== null && ! $user->hasVerifiedEmail()) {
            MailDelivery::attempt(fn () => $user->sendEmailVerificationNotification());
        }

        return new JsonResponse(['message' => __('auth.verification_resent')], 202);
    }
}
