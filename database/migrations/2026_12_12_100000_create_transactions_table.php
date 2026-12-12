<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * transactions (docs/domeniu.md §2, §3).
 *
 * - Amounts are positive integer minor units; the direction comes from `kind` (§1).
 * - `currency` is the account's currency; `counter_amount_minor` (transfers only) is in the destination
 *   account's currency, equal to `amount_minor` when both accounts share a currency (M2/4 decision).
 * - `amount_base_minor` is the RON equivalent; null only while pending without any known rate (§2).
 * - recurring_rule_id, installment_plan_id and import_batch_id get their foreign keys with their tables
 *   (M3, M5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            // No cascade: an account or category in use is archived, never deleted (§3).
            $table->foreignUlid('account_id')->constrained('accounts');
            $table->foreignUlid('counter_account_id')->nullable()->constrained('accounts');
            $table->foreignUlid('category_id')->nullable()->constrained('categories');

            $table->string('kind', 16);
            $table->date('occurred_on');
            $table->bigInteger('amount_minor');
            $table->char('currency', 3);
            $table->bigInteger('counter_amount_minor')->nullable();

            // Exchange rate for 1 unit, as in fx_rates (not an amount of money).
            $table->decimal('fx_rate', 18, 8)->nullable();
            $table->date('fx_rate_date')->nullable();
            $table->string('fx_source', 16);
            $table->string('fx_status', 16);
            $table->boolean('fx_estimated')->default(false);
            $table->bigInteger('amount_base_minor')->nullable();

            $table->string('status', 16);
            $table->string('source', 16)->default('manual');

            $table->ulid('recurring_rule_id')->nullable();
            $table->ulid('installment_plan_id')->nullable();
            $table->unsignedSmallInteger('installment_number')->nullable();
            $table->ulid('import_batch_id')->nullable();
            $table->string('import_hash', 64)->nullable();

            $table->string('description', 255)->nullable();
            $table->string('merchant', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Idempotency (§3).
            $table->unique(['recurring_rule_id', 'occurred_on']);
            $table->unique(['installment_plan_id', 'installment_number']);
            $table->unique(['user_id', 'account_id', 'import_hash']);

            // Performance (§3), plus the lookups behind "is this account / category used".
            $table->index(['user_id', 'occurred_on']);
            $table->index(['user_id', 'status', 'occurred_on']);
            $table->index('account_id');
            $table->index('counter_account_id');
            $table->index('category_id');
        });

        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_kind_check CHECK (kind IN ('income', 'expense', 'transfer'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_status_check CHECK (status IN ('planned', 'confirmed', 'skipped'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_source_check CHECK (source IN ('manual', 'recurring', 'installment', 'csv_import', 'receipt'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_fx_source_check CHECK (fx_source IN ('bnr', 'manual'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_fx_status_check CHECK (fx_status IN ('ok', 'pending'))");

        // Stored amounts are positive (§1). The RON equivalent may round to 0 for a tiny foreign amount.
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_check CHECK (amount_minor > 0)');
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_counter_amount_check CHECK (counter_amount_minor IS NULL OR counter_amount_minor > 0)');
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_base_check CHECK (amount_base_minor IS NULL OR amount_base_minor >= 0)');
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_fx_rate_check CHECK (fx_rate IS NULL OR fx_rate > 0)');

        // A transfer has two different accounts, a received amount and no category; the others have neither.
        DB::statement(<<<'SQL'
            ALTER TABLE transactions ADD CONSTRAINT transactions_transfer_check CHECK (
                (kind = 'transfer' AND counter_account_id IS NOT NULL AND counter_account_id <> account_id
                    AND counter_amount_minor IS NOT NULL AND category_id IS NULL)
                OR (kind <> 'transfer' AND counter_account_id IS NULL AND counter_amount_minor IS NULL)
            )
        SQL);

        // At most one of the recurring / installment links (§3).
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_single_link_check CHECK (num_nonnulls(recurring_rule_id, installment_plan_id) <= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
