<?php

namespace App\Http\Requests\Accounts;

use App\Domain\Money\SupportedCurrencies;
use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Edit an account (S3): name, type and — while the account has no transactions — currency.
 * The balance is read-only on edit (M2/3 decision); it is computed from the transactions (M2/6).
 */
class UpdateAccountRequest extends FormRequest
{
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
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'type' => ['sometimes', 'required', 'string', Rule::in(Account::TYPES)],
            'currency' => ['sometimes', 'required', 'string', Rule::in(SupportedCurrencies::ALL)],
        ];
    }
}
