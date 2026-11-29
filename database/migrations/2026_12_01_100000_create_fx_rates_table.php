<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BNR reference rates (docs/domeniu.md §2, §3). Global table, not per user.
 * `rate` is the rate for 1 unit of the currency (BNR `multiplier` already applied), in lei.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fx_rates', function (Blueprint $table) {
            $table->id();
            $table->char('currency', 3);
            $table->date('rate_date');
            $table->decimal('rate', 18, 8);
            $table->string('source', 16)->default('bnr');
            $table->timestamps();

            $table->unique(['currency', 'rate_date']);
            // "Most recent rate on or before D": index on (currency, rate_date) via the unique index.
        });

        DB::statement('ALTER TABLE fx_rates ADD CONSTRAINT fx_rates_rate_positive CHECK (rate > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('fx_rates');
    }
};
