<?php

namespace App\Http\Requests\Fx;

use App\Domain\Money\SupportedCurrencies;
use App\Http\Requests\Transactions\TransactionRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /fx/rate: the rate a transaction of that currency and date would get (T4 preview). */
class FxRateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $currency = $this->query('currency');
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
            'currency' => ['required', 'string', Rule::in(SupportedCurrencies::ALL)],
            'date' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.TransactionRequest::FIRST_DATE, 'before_or_equal:'.TransactionRequest::LAST_DATE,
            ],
        ];
    }
}
