<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cycle settings (docs/domeniu.md §3, §6). Partial update: only the sent fields change.
 */
class UpdateSettingsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'salary_day' => ['sometimes', 'required', 'integer', 'between:1,31'],
            'cycle_mode' => ['sometimes', 'required', 'string', Rule::in(['salary', 'calendar'])],
            'include_carryover' => ['sometimes', 'required', 'boolean'],
            // IANA identifiers (DateTimeZone::ALL).
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all'],
        ];
    }
}
