<?php

namespace App\Http\Controllers\Api;

use App\Http\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Category\ListCategoriesRequest;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService
    ) {}

    #[Authorize('viewAny', Category::class)]
    public function index(ListCategoriesRequest $request): JsonResponse
    {
        return ApiResponse::paginated(
            'Categories retrieved successfully.',
            $this->categoryService->paginate(
                filters: $request->filters(),
                sortBy: $request->sortBy(),
                sortDir: $request->sortDirection(),
                perPage: $request->perPage(),
                cursor: $request->cursor()
            )
        );
    }

    #[Authorize('create', Category::class)]
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        return ApiResponse::success(
            'Category created successfully.',
            $this->categoryService->create($request->validated()),
            201
        );
    }

    #[Authorize('view', 'category')]
    public function show(Request $request, Category $category): JsonResponse
    {
        return ApiResponse::success(
            'Category retrieved successfully.',
            $this->categoryService->show($category, $request->query('include') === 'products')
        );
    }

    #[Authorize('update', 'category')]
    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        return ApiResponse::success('Category updated successfully.', $this->categoryService->update($category, $request->validated()));
    }

    #[Authorize('delete', 'category')]
    public function destroy(Category $category): JsonResponse
    {
        $this->categoryService->delete($category);

        return ApiResponse::success('Category deleted successfully.');
    }

    #[Authorize('viewTrashed', Category::class)]
    public function trashed(ListCategoriesRequest $request): JsonResponse
    {
        return ApiResponse::paginated(
            'Trashed categories retrieved successfully.',
            $this->categoryService->paginateTrashed(
                filters: $request->filters(),
                sortBy: $request->sortBy(),
                sortDir: $request->sortDirection(),
                perPage: $request->perPage(),
                cursor: $request->cursor()
            )
        );
    }

    #[Authorize('restore', 'category')]
    public function restore(Category $category): JsonResponse
    {
        return ApiResponse::success('Category restored successfully.', $this->categoryService->restore($category));
    }

    #[Authorize('forceDelete', 'category')]
    public function forceDestroy(Category $category): JsonResponse
    {
        $this->categoryService->forceDelete($category);

        return ApiResponse::success('Category deleted successfully.');
    }
}
