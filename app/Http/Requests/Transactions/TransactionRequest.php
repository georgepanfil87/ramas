<?php

namespace App\Http\Requests\Transactions;

use App\Domain\Money\SupportedCurrencies;
use App\Http\Requests\Accounts\StoreAccountRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Rules\PlainText;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared rules for creating and editing a transaction (docs/domeniu.md §2, §3; module M2, step 4).
 *
 * - The category must match the kind (income / expense); a transfer has no category and needs two
 *   different accounts.
 * - Accounts and categories are looked up through the authenticated user: another user's id fails
 *   validation exactly like a missing one (never confirms that it exists).
 * - New references must be active; on edit, the archived account or category already on the
 *   transaction may stay.
 * - `fx_rate` (manual rate, fx_source = manual) only for a foreign-currency account; `null` on edit goes
 *   back to BNR.
 * - `counter_amount_minor` (transfers): optional; equal to the amount when both accounts share a currency.
 */
abstract class TransactionRequest extends FormRequest
{
    public const FIRST_DATE = '2005-01-01';

    public const LAST_DATE = '2099-12-31';

    /** The transaction being edited, or null on create. */
    abstract protected function existing(): ?Transaction;

    protected function prepareForValidation(): void
    {
        // "4,9750" and "4.9750" are the same rate.
        $rate = $this->input('fx_rate');
        if (is_string($rate)) {
            $this->merge(['fx_rate' => str_replace(',', '.', trim($rate))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $existing = $this->existing();
        $isTransfer = fn (): bool => $this->input('kind') === 'transfer';

        return [
            'kind' => $existing === null
                ? ['required', 'string', Rule::in(Transaction::KINDS)]
                : ['required', 'string', Rule::in([$existing->kind])],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.self::FIRST_DATE, 'before_or_equal:'.self::LAST_DATE],
            'amount_minor' => ['required', 'integer', 'min:1', 'max:'.StoreAccountRequest::MAX_MINOR],
            'account_id' => ['required', 'string', 'ulid', $this->ownAccount($existing?->account_id)],
            'counter_account_id' => [
                Rule::requiredIf($isTransfer),
                Rule::prohibitedIf(fn () => ! $isTransfer()),
                'nullable', 'string', 'ulid', 'different:account_id',
                $this->ownAccount($existing?->counter_account_id),
            ],
            'category_id' => [
                Rule::requiredIf(fn () => ! $isTransfer()),
                Rule::prohibitedIf($isTransfer),
                'nullable', 'string', 'ulid',
                $this->ownCategory($existing?->category_id),
            ],
            'counter_amount_minor' => [
                Rule::prohibitedIf(fn () => ! $isTransfer()),
                'nullable', 'integer', 'min:1', 'max:'.StoreAccountRequest::MAX_MINOR,
            ],
            'fx_rate' => ['nullable', 'string', 'regex:/^\d{1,5}(\.\d{1,8})?$/', $this->positiveRate()],
            'description' => ['nullable', 'string', 'max:255', new PlainText],
            'merchant' => ['nullable', 'string', 'max:255', new PlainText],
            'notes' => ['nullable', 'string', 'max:2000', new PlainText],
        ];
    }

    /**
     * Rules that need the account's currency.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['account_id', 'counter_account_id', 'amount_minor'])) {
                return;
            }

            $account = $this->account('account_id');
            if ($account === null) {
                return;
            }

            if ($this->filled('fx_rate') && $account->currency === SupportedCurrencies::BASE) {
                $validator->errors()->add('fx_rate', __('resources.transactions.fx_rate_ron'));
            }

            $counter = $this->input('kind') === 'transfer' ? $this->account('counter_account_id') : null;
            $given = $this->input('counter_amount_minor');
            if ($counter !== null && $given !== null && $counter->currency === $account->currency
                && (int) $given !== (int) $this->input('amount_minor')) {
                $validator->errors()->add('counter_amount_minor', __('resources.transactions.counter_same_currency'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kind.in' => $this->existing() === null
                ? __('validation.in', ['attribute' => __('validation.attributes.kind')])
                : __('resources.transactions.kind_locked'),
            'category_id.required' => __('resources.transactions.category_required'),
            'category_id.prohibited' => __('resources.transactions.transfer_without_category'),
            'counter_account_id.required' => __('resources.transactions.counter_account_required'),
            'counter_account_id.prohibited' => __('resources.transactions.counter_only_transfer'),
            'counter_account_id.different' => __('resources.transactions.same_account'),
            'counter_amount_minor.prohibited' => __('resources.transactions.counter_amount_only_transfer'),
            'fx_rate.regex' => __('resources.transactions.fx_rate_format'),
        ];
    }

    protected function owner(): User
    {
        /** @var User */
        return $this->user();
    }

    private function account(string $field): ?Account
    {
        $id = $this->input($field);

        return is_string($id) ? $this->owner()->accounts()->find($id) : null;
    }

    /** An account of the authenticated user; active, unless it is the one already on the transaction. */
    private function ownAccount(?string $current): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($current): void {
            if (! is_string($value)) {
                return;
            }

            $account = $this->owner()->accounts()->find($value);
            if ($account === null || ($account->archived_at !== null && $value !== $current)) {
                $fail(__('resources.transactions.account_unavailable'));
            }
        };
    }

    /** A category of the authenticated user, of the transaction's kind; active unless already on it. */
    private function ownCategory(?string $current): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($current): void {
            if (! is_string($value)) {
                return;
            }

            /** @var Category|null $category */
            $category = $this->owner()->categories()->find($value);
            if ($category === null || ($category->archived_at !== null && $value !== $current)) {
                $fail(__('resources.transactions.category_unavailable'));

                return;
            }

            if ($category->kind !== $this->input('kind')) {
                $fail(__('resources.transactions.category_kind_mismatch'));
            }
        };
    }

    private function positiveRate(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && preg_match('/^[0.]+$/', $value) === 1) {
                $fail(__('resources.transactions.fx_rate_format'));
            }
        };
    }
}
