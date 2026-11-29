<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailRequest;
use App\Support\MailDelivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

/**
 * Sends a reset link if the account exists. The answer never reveals whether it does.
 */
class ForgotPasswordController extends Controller
{
    public function __invoke(EmailRequest $request): JsonResponse
    {
        // Neutral answer even if the email cannot be sent: the failure is reported, never revealed.
        MailDelivery::attempt(
            fn () => Password::broker()->sendResetLink(['email' => $request->string('email')->toString()]),
        );

        return new JsonResponse(['message' => __('passwords.sent')], 202);
    }
}
