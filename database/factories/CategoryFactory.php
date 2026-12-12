<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Categorie '.fake()->unique()->numberBetween(1, 999999),
            'kind' => 'expense',
            'icon' => 'tag',
            'color' => '#5B8F63',
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => ['kind' => 'income']);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['archived_at' => now()]);
    }
}
