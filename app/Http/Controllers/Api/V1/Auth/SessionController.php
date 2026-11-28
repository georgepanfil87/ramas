<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Cookie-based SPA session (Sanctum). Unverified users can log in; protected routes answer 403.
 */
class SessionController extends Controller
{
    public function store(LoginRequest $request): UserResource
    {
        // Login only makes sense from the SPA (stateful, with a session). Answer before checking the
        // password, so the response never depends on whether the credentials are correct.
        if (! $request->hasSession()) {
            abort(419);
        }

        /** @var array{email: string, password: string} $credentials */
        $credentials = $request->validated();

        if (! Auth::guard('web')->attempt($credentials)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        return new UserResource(Auth::guard('web')->user());
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
