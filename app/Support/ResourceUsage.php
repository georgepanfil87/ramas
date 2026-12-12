<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Whether an account or a category is used (docs/domeniu.md §3: a used category is archived, not deleted;
 * an account's currency is fixed once it has transactions).
 *
 * The tables that reference them arrive with later steps (transactions in M2/4; recurring rules and
 * installment plans in M3): each is checked once it exists (M2/3 decision).
 */
final class ResourceUsage
{
    /** @var array<string, list<string>> table => columns referencing an account */
    private const ACCOUNT_REFERENCES = [
        'transactions' => ['account_id', 'counter_account_id'],
        'recurring_rules' => ['account_id', 'counter_account_id'],
        'installment_plans' => ['account_id'],
    ];

    /** @var array<string, list<string>> table => columns referencing a category */
    private const CATEGORY_REFERENCES = [
        'transactions' => ['category_id'],
        'recurring_rules' => ['category_id'],
        'installment_plans' => ['category_id'],
        'categorization_rules' => ['category_id'],
    ];

    /** Transactions only: the rule for changing an account's currency. */
    public static function accountHasTransactions(Account $account): bool
    {
        return self::referenced($account->getKey(), ['transactions' => self::ACCOUNT_REFERENCES['transactions']]);
    }

    public static function accountIsUsed(Account $account): bool
    {
        return self::referenced($account->getKey(), self::ACCOUNT_REFERENCES);
    }

    public static function categoryIsUsed(Category $category): bool
    {
        return self::referenced($category->getKey(), self::CATEGORY_REFERENCES);
    }

    /**
     * @param  array<string, list<string>>  $references
     */
    private static function referenced(string $id, array $references): bool
    {
        foreach ($references as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where(function ($where) use ($columns, $id): void {
                foreach ($columns as $column) {
                    $where->orWhere($column, $id);
                }
            });

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }
}
