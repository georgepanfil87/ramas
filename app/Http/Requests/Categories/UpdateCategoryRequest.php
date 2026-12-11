<?php

namespace App\Http\Requests\Categories;

use App\Models\Category;
use App\Models\User;
use App\Support\CategoryAppearance;
use Illuminate\Validation\Rule;

/**
 * Edit a category: name, icon, color. The kind never changes (a category used on expenses cannot
 * become income — M2/3 decision).
 */
class UpdateCategoryRequest extends StoreCategoryRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Loaded through the user; a missing or foreign category is answered with 404 by the controller.
        $id = $this->route('id');
        /** @var User $user */
        $user = $this->user();
        $category = is_string($id) ? $user->categories()->find($id) : null;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:60', $this->uniqueName($category, $category?->kind)],
            'kind' => ['prohibited'],
            'icon' => ['sometimes', 'required', 'string', Rule::in(CategoryAppearance::ICONS)],
            'color' => ['sometimes', 'required', 'string', Rule::in(CategoryAppearance::COLORS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['kind.prohibited' => __('resources.categories.kind_locked')];
    }
}
