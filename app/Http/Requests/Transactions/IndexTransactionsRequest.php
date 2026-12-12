<?php

namespace App\Http\Requests\Transactions;

use App\Models\Transaction;
use App\Rules\PlainText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the transaction list (T1): period, account (source or destination), category, kind, status,
 * free text (description, merchant, notes, or an amount), and pagination.
 */
class IndexTransactionsRequest extends FormRequest
{
    public const PER_PAGE = 50;

    public const MAX_PER_PAGE = 100;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
            'account_id' => ['sometimes', 'string', 'ulid'],
            'category_id' => ['sometimes', 'string', 'ulid'],
            'kind' => ['sometimes', 'string', Rule::in(Transaction::KINDS)],
            'status' => ['sometimes', 'string', Rule::in(Transaction::STATUSES)],
            'q' => ['sometimes', 'nullable', 'string', 'max:100', new PlainText],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
