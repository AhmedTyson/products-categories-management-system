<?php

namespace App\Http\Controllers\Api;

use App\Http\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Product\ListProductsRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Requests\Product\StoreProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    #[Authorize('viewAny', Product::class)]
    public function index(ListProductsRequest $request): JsonResponse
    {
        return ApiResponse::paginated(
            'Products retrieved successfully.',
            $this->productService->paginate(
                filters: $request->filters(),
                sortBy: $request->sortBy(),
                sortDir: $request->sortDirection(),
                perPage: $request->perPage(),
                cursor: $request->cursor()
            )
        );
    }

    #[Authorize('create', Product::class)]
    public function store(StoreProductRequest $request): JsonResponse
    {
        return ApiResponse::success(
            'Product created successfully.',
            $this->productService->create(
                attributes: $request->validated(),
                image: $request->file('image')
            ),
            201
        );
    }

    #[Authorize('view', 'product')]
    public function show(Product $product): JsonResponse
    {
        return ApiResponse::success('Product retrieved successfully.', $this->productService->show($product));
    }

    #[Authorize('update', 'product')]
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        return ApiResponse::success(
            'Product updated successfully.',
            $this->productService->update(
                product: $product,
                attributes: $request->validated(),
                image: $request->file('image'),
                removeImage: $request->boolean('remove_image')
            )
        );
    }

    #[Authorize('delete', 'product')]
    public function destroy(Product $product): JsonResponse
    {
        $this->productService->delete($product);

        return ApiResponse::success('Product deleted successfully.');
    }

    #[Authorize('viewTrashed', Product::class)]
    public function trashed(ListProductsRequest $request): JsonResponse
    {
        return ApiResponse::paginated(
            'Trashed products retrieved successfully.',
            $this->productService->paginateTrashed(
                filters: $request->filters(),
                sortBy: $request->sortBy(),
                sortDir: $request->sortDirection(),
                perPage: $request->perPage(),
                cursor: $request->cursor()
            )
        );
    }

    #[Authorize('restore', 'product')]
    public function restore(Product $product): JsonResponse
    {
        return ApiResponse::success('Product restored successfully.', $this->productService->restore($product));
    }

    #[Authorize('forceDelete', 'product')]
    public function forceDestroy(Product $product): JsonResponse
    {
        $this->productService->forceDelete($product);

        return ApiResponse::success('Product deleted successfully.');
    }
}
