<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Free text the database can store: valid UTF-8 and no control characters (tabs and line breaks
 * allowed). Postgres refuses the rest, and its error would otherwise quote the row (CLAUDE.md §6).
 */
class PlainText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1) {
            $fail('validation.plain_text')->translate();
        }
    }
}
