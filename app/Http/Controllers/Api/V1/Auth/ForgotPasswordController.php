<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

/**
 * Sends a reset link if the account exists. The answer never reveals whether it does.
 */
class ForgotPasswordController extends Controller
{
    public function __invoke(EmailRequest $request): JsonResponse
    {
        Password::broker()->sendResetLink(['email' => $request->string('email')->toString()]);

        return new JsonResponse(['message' => __('passwords.sent')], 202);
    }
}
