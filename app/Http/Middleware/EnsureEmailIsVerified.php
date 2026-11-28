<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protected API routes: an authenticated user whose email is not verified gets a uniform 403.
 */
class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return new JsonResponse([
                'message' => __('auth.unverified'),
                'errors' => new \stdClass,
            ], 403);
        }

        /** @var Response */
        return $next($request);
    }
}
