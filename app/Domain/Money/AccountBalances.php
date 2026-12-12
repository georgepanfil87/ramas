<?php

namespace App\Domain\Money;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Account balances (module M2, step 6), in each account's currency:
 * opening balance + confirmed flows — income +, expense −, transfer − on the source account and
 * + counter_amount_minor on the destination account.
 *
 * Only transactions dated after `opening_date` count: the opening balance is the "Sold actual" typed
 * when the account was created, which already includes everything up to that day (M2/6 decision).
 *
 * One aggregated query for all the user's accounts (criterion of step 6).
 */
final class AccountBalances
{
    /**
     * @return array<string, int> account id => balance in minor units of the account's currency
     */
    public static function forUser(User $user, ?string $accountId = null): array
    {
        $rows = DB::select(<<<'SQL'
            select a.id, a.opening_balance_minor + coalesce(sum(legs.flow), 0) as balance_minor
            from accounts a
            left join (
                select t.account_id, t.occurred_on,
                       case when t.kind = 'income' then t.amount_minor else -t.amount_minor end as flow
                from transactions t
                where t.user_id = :user_a and t.status = 'confirmed'
                union all
                select t.counter_account_id, t.occurred_on, t.counter_amount_minor
                from transactions t
                where t.user_id = :user_b and t.status = 'confirmed' and t.kind = 'transfer'
            ) legs on legs.account_id = a.id and legs.occurred_on > a.opening_date
            where a.user_id = :user_c and (cast(:account_a as text) is null or a.id = :account_b)
            group by a.id, a.opening_balance_minor
            SQL, [
            'user_a' => $user->id,
            'user_b' => $user->id,
            'user_c' => $user->id,
            'account_a' => $accountId,
            'account_b' => $accountId,
        ]);

        $balances = [];
        foreach ($rows as $row) {
            /** @var object{id: string, balance_minor: int|string} $row */
            $value = filter_var($row->balance_minor, FILTER_VALIDATE_INT);
            if (! is_int($value)) {
                throw AmountOutOfRange::create();
            }
            $balances[$row->id] = $value;
        }

        return $balances;
    }
}
