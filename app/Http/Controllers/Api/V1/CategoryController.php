<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\User;
use App\Support\ResourceUsage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * /api/v1/categories (S4). Loaded through the authenticated user: another user's category answers 404.
 */
class CategoryController extends Controller
{
    /** Active categories (selectors); `?with_archived=1` adds the archived ones; `?kind=` filters. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['kind' => ['sometimes', Rule::in(Category::KINDS)]]);

        $categories = $this->user($request)->categories()
            ->when($request->filled('kind'), fn ($query) => $query->where('kind', $request->string('kind')->toString()))
            ->when(! $request->boolean('with_archived'), fn ($query) => $query->whereNull('archived_at'))
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('created_at')
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = new Category($request->validated());
        $category->user_id = $this->user($request)->id;
        $this->saveUniquely($category);

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $id): CategoryResource
    {
        return new CategoryResource($this->find($request, $id, 'view'));
    }

    public function update(UpdateCategoryRequest $request, string $id): CategoryResource
    {
        $category = $this->find($request, $id, 'update');
        $this->saveUniquely($category->fill($request->validated()));

        return new CategoryResource($category);
    }

    /** A used category is never deleted, only archived (docs/domeniu.md §3). */
    public function destroy(Request $request, string $id): Response|JsonResponse
    {
        $category = $this->find($request, $id, 'delete');

        if (ResourceUsage::categoryIsUsed($category)) {
            return new JsonResponse(['message' => __('resources.categories.in_use'), 'errors' => new \stdClass], 409);
        }

        $category->delete();

        return response()->noContent();
    }

    public function archive(Request $request, string $id): CategoryResource
    {
        $category = $this->find($request, $id, 'update');
        $category->archived_at ??= now();
        $category->save();

        return new CategoryResource($category);
    }

    public function restore(Request $request, string $id): CategoryResource
    {
        $category = $this->find($request, $id, 'update');
        $category->archived_at = null;
        $category->save();

        return new CategoryResource($category);
    }

    /** Two simultaneous requests can pass validation with the same name: the unique index decides (422, not 500). */
    private function saveUniquely(Category $category): void
    {
        try {
            $category->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => __('resources.categories.name_taken')]);
        }
    }

    private function find(Request $request, string $id, string $ability): Category
    {
        $category = $this->user($request)->categories()->findOrFail($id);
        Gate::authorize($ability, $category);

        return $category;
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
