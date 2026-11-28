<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Str;

/**
 * Emails are stored and compared in lower case, trimmed.
 */
trait NormalizesEmail
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }
}
