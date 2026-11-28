<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rebuilds the auth tables from the Laravel skeleton with ULID keys (CLAUDE.md §4)
 * and the user settings from docs/domeniu.md §3.
 *
 * The skeleton migration already ran in production on empty tables, so the tables are
 * recreated instead of altered. The migration refuses to run if any user exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && DB::table('users')->exists()) {
            throw new RuntimeException('users is not empty: refusing to rebuild the auth tables.');
        }

        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->char('base_currency', 3)->default('RON');
            $table->unsignedSmallInteger('salary_day')->default(1);
            $table->string('cycle_mode', 16)->default('salary');
            $table->boolean('include_carryover')->default(true);
            $table->string('timezone', 64)->default('Europe/Bucharest');
            $table->timestamp('onboarded_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_base_currency_check CHECK (base_currency = 'RON')");
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_salary_day_check CHECK (salary_day BETWEEN 1 AND 31)');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_cycle_mode_check CHECK (cycle_mode IN ('salary', 'calendar'))");

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUlid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }
};
