<?php

namespace App\Http\Requests\Accounts;

use App\Domain\Money\SupportedCurrencies;
use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * New account (S3). "Sold actual" arrives as integer minor units and becomes the opening balance,
 * dated today in the user's time zone (M2/3 decisions); zero or positive.
 */
class StoreAccountRequest extends FormRequest
{
    /** 9.999.999.999.999,99 — the largest amount the UI parser accepts (resources/js/lib/money.ts). */
    public const MAX_MINOR = 999_999_999_999_999;

    protected function prepareForValidation(): void
    {
        $currency = $this->input('currency');
        if (is_string($currency)) {
            $this->merge(['currency' => strtoupper(trim($currency))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::in(Account::TYPES)],
            'currency' => ['required', 'string', Rule::in(SupportedCurrencies::ALL)],
            'opening_balance_minor' => ['required', 'integer', 'min:0', 'max:'.self::MAX_MINOR],
        ];
    }
}
