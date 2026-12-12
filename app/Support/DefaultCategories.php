<?php

namespace App\Support;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * The default categories created at registration (docs/domeniu.md §3), with the icons and colors
 * proposed at M2/3 (the documentation gives none). The user can change or archive them in S4.
 */
final class DefaultCategories
{
    /** @var list<array{0: string, 1: string, 2: string}> name, lucide icon, color */
    public const INCOME = [
        ['Salariu', 'briefcase', '#5B8F63'],
        ['Bonusuri', 'sparkles', '#B89A2E'],
        ['Freelance', 'laptop', '#4F7FAF'],
        ['Chirii încasate', 'key-round', '#8A6A48'],
        ['Dobânzi și dividende', 'percent', '#3F8F86'],
        ['Cadouri primite', 'gift', '#A85A6A'],
        ['Alte venituri', 'circle-plus', '#6B7A90'],
    ];

    /** @var list<array{0: string, 1: string, 2: string}> */
    public const EXPENSE = [
        ['Locuință', 'house', '#8A6A48'],
        ['Utilități', 'zap', '#B89A2E'],
        ['Alimente', 'shopping-cart', '#5B8F63'],
        ['Restaurante și livrări', 'utensils', '#C47A3E'],
        ['Transport și combustibil', 'fuel', '#4F7FAF'],
        ['Mașină', 'car', '#6B7A90'],
        ['Sănătate', 'heart-pulse', '#A85A6A'],
        ['Abonamente', 'repeat', '#8E6BAF'],
        ['Telefon și internet', 'smartphone', '#3F8F86'],
        ['Haine', 'shirt', '#C47A3E'],
        ['Casă și electronice', 'laptop', '#6B7A90'],
        ['Educație', 'graduation-cap', '#2F5D8A'],
        ['Divertisment', 'clapperboard', '#8E6BAF'],
        ['Călătorii', 'plane', '#A85A6A'],
        ['Cadouri', 'gift', '#B89A2E'],
        ['Animale', 'paw-print', '#7E8F3A'],
        ['Taxe și impozite', 'landmark', '#9A8F80'],
        ['Alte cheltuieli', 'circle-ellipsis', '#8A6A48'],
    ];

    /** Creates the defaults for a user that has no categories yet (idempotent). */
    public static function createFor(User $user): void
    {
        if (Category::query()->forUser($user)->exists()) {
            return;
        }

        Category::query()->insert(self::rows($user->getKey()));
    }

    /**
     * Raw rows, also used by the data migration for users registered before M2/3.
     *
     * @return list<array<string, string|Carbon|null>>
     */
    public static function rows(string $userId): array
    {
        $now = now();
        $rows = [];
        foreach (['income' => self::INCOME, 'expense' => self::EXPENSE] as $kind => $categories) {
            foreach ($categories as [$name, $icon, $color]) {
                $rows[] = [
                    // Same format as HasUlids (lower-case ULID).
                    'id' => strtolower((string) Str::ulid()),
                    'user_id' => $userId,
                    'name' => $name,
                    'kind' => $kind,
                    'icon' => $icon,
                    'color' => $color,
                    'archived_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        return $rows;
    }
}
