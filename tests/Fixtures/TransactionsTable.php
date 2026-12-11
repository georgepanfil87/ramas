<?php

namespace Tests\Fixtures;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Until M2/4 brings the real `transactions` table, tests create a minimal one (inside the test
 * transaction) to prove the rules that depend on it: an account with transactions keeps its currency,
 * and used accounts and categories are archived instead of deleted. Once the real table exists the
 * helper only inserts rows.
 */
final class TransactionsTable
{
    public static function ensure(): void
    {
        if (Schema::hasTable('transactions')) {
            return;
        }

        Schema::create('transactions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('user_id');
            $table->ulid('account_id');
            $table->ulid('counter_account_id')->nullable();
            $table->ulid('category_id')->nullable();
        });
    }

    /**
     * @param  array{user_id: string, account_id: string, counter_account_id?: string|null, category_id?: string|null}  $references
     */
    public static function insert(array $references): void
    {
        self::ensure();

        DB::table('transactions')->insert(['id' => strtolower((string) Str::ulid())] + $references + [
            'counter_account_id' => null,
            'category_id' => null,
        ]);
    }
}
