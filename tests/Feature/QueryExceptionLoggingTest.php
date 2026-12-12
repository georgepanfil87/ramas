<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * SQL errors never put amounts or descriptions in the logs (CLAUDE.md §6). Masking keeps the bindings out
 * of the SQL part of the message; Postgres may still quote a value in its own error text, hence the
 * SQLSTATE-only report below.
 */
it('masks the bindings in SQL error messages', function () {
    try {
        DB::select('select missing_column from transactions where description = ? and amount_minor = ?', ['Kaufland', 23045]);
        test()->fail('expected a query exception');
    } catch (QueryException $e) {
        expect($e->getMessage())->not->toContain('Kaufland')->not->toContain('23045');
    }
});

it('reports a query exception with its SQLSTATE only', function () {
    Log::spy();
    $user = User::factory()->create();

    try {
        // Violates transactions_amount_check: Postgres would quote the whole failing row.
        DB::table('transactions')->insert([
            'id' => strtolower((string) str()->ulid()), 'user_id' => $user->id, 'account_id' => strtolower((string) str()->ulid()),
            'kind' => 'expense', 'occurred_on' => '2027-01-09', 'amount_minor' => -23045, 'currency' => 'RON',
            'fx_source' => 'bnr', 'fx_status' => 'ok', 'status' => 'confirmed', 'description' => 'Kaufland',
        ]);
        test()->fail('expected a query exception');
    } catch (QueryException $e) {
        report($e);
    }

    Log::shouldHaveReceived('error')->once()->withArgs(
        fn (string $message, array $context) => $message === 'db.query_failed' && array_keys($context) === ['sqlstate'],
    );
});
