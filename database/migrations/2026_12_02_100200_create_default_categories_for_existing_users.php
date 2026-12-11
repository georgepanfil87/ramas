<?php

use App\Support\DefaultCategories;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Users registered before M2/3 get the default categories too (docs/domeniu.md §3).
 */
return new class extends Migration
{
    public function up(): void
    {
        $userIds = DB::table('users')
            ->whereNotExists(fn ($query) => $query->from('categories')->whereColumn('categories.user_id', 'users.id'))
            ->pluck('id');

        foreach ($userIds as $userId) {
            DB::table('categories')->insert(DefaultCategories::rows((string) $userId));
        }
    }

    public function down(): void
    {
        // Categories are dropped with their table.
    }
};
