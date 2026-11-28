<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Opened from the email link, possibly on another device: no session required.
 * Always redirects to the SPA login page with ?verified=ok|expired|invalid.
 */
class VerifyEmailController extends Controller
{
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        if (! URL::hasCorrectSignature($request)) {
            return $this->toLogin('invalid');
        }

        $user = User::query()->find($id);

        if ($user === null || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $this->toLogin('invalid');
        }

        if ($user->hasVerifiedEmail()) {
            return $this->toLogin('ok');
        }

        if (! URL::signatureHasNotExpired($request)) {
            return $this->toLogin('expired');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return $this->toLogin('ok');
    }

    private function toLogin(string $status): RedirectResponse
    {
        return redirect()->to(url('/login').'?verified='.$status);
    }
}
