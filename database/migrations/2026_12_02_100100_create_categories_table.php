<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * categories (docs/domeniu.md §3): name, kind, icon (lucide name), color, archived_at. Flat list.
 * A used category is archived, never deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('kind', 16);
            $table->string('icon', 48);
            $table->char('color', 7);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'kind', 'archived_at']);
        });

        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_kind_check CHECK (kind IN ('income', 'expense'))");
        // One name per kind and user, case-insensitive.
        DB::statement('CREATE UNIQUE INDEX categories_user_kind_name_unique ON categories (user_id, kind, lower(name))');
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
