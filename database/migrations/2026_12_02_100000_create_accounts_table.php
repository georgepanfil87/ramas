<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * accounts (docs/domeniu.md §3): name, type, currency, opening_balance_minor, opening_date, archived_at.
 * The opening balance is the "Sold actual" typed at creation (M2/3 decision), zero or positive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 16);
            $table->char('currency', 3);
            $table->bigInteger('opening_balance_minor')->default(0);
            $table->date('opening_date');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'archived_at']);
        });

        DB::statement("ALTER TABLE accounts ADD CONSTRAINT accounts_type_check CHECK (type IN ('cash', 'current', 'credit_card', 'savings'))");
        DB::statement('ALTER TABLE accounts ADD CONSTRAINT accounts_opening_balance_check CHECK (opening_balance_minor >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
