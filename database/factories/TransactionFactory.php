<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A confirmed RON expense by default; the account and category belong to the same user.
 *
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'account_id' => fn (array $attributes) => Account::factory()->create(['user_id' => $attributes['user_id']])->id,
            'counter_account_id' => null,
            'category_id' => fn (array $attributes) => Category::factory()->create(['user_id' => $attributes['user_id']])->id,
            'kind' => 'expense',
            'occurred_on' => '2027-01-12',
            'amount_minor' => 1000,
            'currency' => fn (array $attributes) => Account::query()->withoutGlobalScopes()->whereKey($attributes['account_id'])->value('currency'),
            'counter_amount_minor' => null,
            'fx_rate' => '1',
            'fx_rate_date' => fn (array $attributes) => $attributes['occurred_on'],
            'fx_source' => 'bnr',
            'fx_status' => 'ok',
            'fx_estimated' => false,
            'amount_base_minor' => fn (array $attributes) => $attributes['amount_minor'],
            'status' => 'confirmed',
            'source' => 'manual',
        ];
    }

    public function income(): static
    {
        return $this->state([
            'kind' => 'income',
            'category_id' => fn (array $attributes) => Category::factory()->income()->create(['user_id' => $attributes['user_id']])->id,
        ]);
    }

    /** RON → RON between two accounts of the same user. */
    public function transfer(): static
    {
        // Closures: expanded after user_id is resolved (state closures would still see a UserFactory).
        return $this->state([
            'kind' => 'transfer',
            'category_id' => null,
            'counter_account_id' => fn (array $attributes) => Account::factory()->create(['user_id' => $attributes['user_id'], 'name' => 'Economii', 'type' => 'savings'])->id,
            'counter_amount_minor' => fn (array $attributes) => $attributes['amount_minor'],
        ]);
    }
}
