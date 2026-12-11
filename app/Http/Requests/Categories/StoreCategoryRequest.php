<?php

namespace App\Http\Requests\Categories;

use App\Models\Category;
use App\Models\User;
use App\Support\CategoryAppearance;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        if (is_string($name)) {
            $this->merge(['name' => trim($name)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', $this->uniqueName()],
            'kind' => ['required', 'string', Rule::in(Category::KINDS)],
            'icon' => ['required', 'string', Rule::in(CategoryAppearance::ICONS)],
            'color' => ['required', 'string', Rule::in(CategoryAppearance::COLORS)],
        ];
    }

    /** One name per kind for the user, case-insensitive (archived ones included: restore instead). */
    protected function uniqueName(?Category $ignore = null, ?string $kind = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignore, $kind): void {
            $kind ??= $this->input('kind');
            if (! is_string($value) || ! is_string($kind)) {
                return;
            }

            /** @var User $user */
            $user = $this->user();
            $taken = $user->categories()
                ->where('kind', $kind)
                ->whereRaw('lower(name) = lower(?)', [$value])
                ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore?->getKey()))
                ->exists();

            if ($taken) {
                $fail(__('resources.categories.name_taken'));
            }
        };
    }
}
