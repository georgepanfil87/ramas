<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * bcrypt only uses the first 72 bytes of a password and silently ignores the rest.
 * Reject longer passwords instead (bytes, not characters: diacritics take 2 bytes).
 */
class FitsBcrypt implements ValidationRule
{
    public const MAX_BYTES = 72;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > self::MAX_BYTES) {
            $fail('validation.password_too_long')->translate();
        }
    }
}
