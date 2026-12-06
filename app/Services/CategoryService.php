<?php

namespace App\Services;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function __construct(
        private readonly CatalogCache $catalogCache
    ) {}

    public function paginate(array $filters, string $sortBy, string $sortDir, int $perPage, ?Cursor $cursor): array
    {
        $key = $this->catalogCache->key('categories:list', [$filters, $sortBy, $sortDir, $perPage, $cursor?->encode()]);

        return $this->catalogCache->remember($key, function () use ($filters, $sortBy, $sortDir, $perPage, $cursor): array {
            $query = Category::query()
                ->withCount('products')
                ->search($filters['search'] ?? null)
                ->orderBy($sortBy, $sortDir);

            if ($sortBy !== 'id') {
                $query->orderBy('id', $sortDir);
            }

            return $this->catalogCache->page($query->cursorPaginate($perPage, ['*'], 'cursor', $cursor), CategoryResource::class);
        });
    }

    public function paginateTrashed(array $filters, string $sortBy, string $sortDir, int $perPage, ?Cursor $cursor): array
    {
        $query = Category::onlyTrashed()
            ->withCount(['products' => fn (Builder $query): Builder => $query->withTrashed()])
            ->search($filters['search'] ?? null)
            ->orderBy($sortBy, $sortDir);

        if ($sortBy !== 'id') {
            $query->orderBy('id', $sortDir);
        }

        return $this->catalogCache->page(
            $query->cursorPaginate($perPage, ['*'], 'cursor', $cursor),
            CategoryResource::class
        );
    }

    public function show(Category $category, bool $includeProducts = false): array
    {
        $key = $this->catalogCache->key('categories:show', [$category->id, $includeProducts]);

        return $this->catalogCache->remember($key, function () use ($category, $includeProducts): array {
            $category->setAttribute('products_count', $category->products()->count());

            if ($includeProducts) {
                $category->setRelation(
                    'products',
                    $category->products()->latest('id')->limit((int) config('catalog.category.included_products_limit', 50))->get()
                );
            }

            return CategoryResource::make($category)->resolve();
        });
    }

    public function create(array $attributes): array
    {
        try {
            $category = Category::query()->create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'The name has already been taken.']);
        }

        $category->setAttribute('products_count', 0);

        return CategoryResource::make($category)->resolve();
    }

    public function update(Category $category, array $attributes): array
    {
        if ($attributes === []) {
            return CategoryResource::make($category->loadCount('products'))->resolve();
        }

        try {
            $category->update($attributes);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'The name has already been taken.']);
        }

        return CategoryResource::make($category->loadCount('products'))->resolve();
    }

    public function delete(Category $category): void
    {
        $this->ensureCategoryHasNoProducts($category);

        $category->delete();

        Log::info('Category deleted.', [
            'category_id' => $category->id,
            'actor_id' => Auth::id(),
        ]);
    }

    public function restore(Category $category): array
    {
        abort_unless($category->trashed(), 422, 'Category is not deleted.');

        $category->restore();

        Log::info('Category restored.', [
            'category_id' => $category->id,
            'actor_id' => Auth::id(),
        ]);

        return CategoryResource::make($category->loadCount('products'))->resolve();
    }

    public function forceDelete(Category $category): void
    {
        abort_unless($category->trashed(), 422, 'Category is not deleted.');

        $this->ensureCategoryHasNoProducts($category);

        $categoryId = $category->id;

        try {
            $category->forceDelete();
        } catch (QueryException $exception) {
            $this->ensureCategoryHasNoProducts($category);

            throw $exception;
        }

        Log::info('Category permanently deleted.', [
            'category_id' => $categoryId,
            'actor_id' => Auth::id(),
        ]);
    }

    private function ensureCategoryHasNoProducts(Category $category): void
    {
        $count = $category->products()->withTrashed()->count();

        abort_if($count > 0, 409, "Cannot delete category because it still has {$count} ".Str::plural('product', $count).'.');
    }
}
