<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\FitsBcrypt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use NormalizesEmail;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', new FitsBcrypt, Password::min(10)->uncompromised()],
            // Consent to the Terms and the Privacy policy (A2). Required, not stored (M1 step 5 decision).
            'terms' => ['accepted'],
        ];
    }
}
