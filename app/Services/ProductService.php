<?php

namespace App\Services;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProductService
{
    public function __construct(
        private readonly CatalogCache $catalogCache
    ) {}

    public function paginate(array $filters, string $sortBy, string $sortDir, int $perPage, ?Cursor $cursor): array
    {
        $key = $this->catalogCache->key('products:list', [$filters, $sortBy, $sortDir, $perPage, $cursor?->encode()]);

        return $this->catalogCache->remember($key, function () use ($filters, $sortBy, $sortDir, $perPage, $cursor): array {
            $query = Product::query()
                ->with('category')
                ->filter($filters)
                ->orderBy($sortBy, $sortDir);

            if ($sortBy !== 'id') {
                $query->orderBy('id', $sortDir);
            }

            return $this->catalogCache->page($query->cursorPaginate($perPage, ['*'], 'cursor', $cursor), ProductResource::class);
        });
    }

    public function paginateTrashed(array $filters, string $sortBy, string $sortDir, int $perPage, ?Cursor $cursor): array
    {
        $query = Product::onlyTrashed()
            ->with(['category' => fn (BelongsTo $query): BelongsTo => $query->withTrashed()])
            ->filter($filters)
            ->orderBy($sortBy, $sortDir);

        if ($sortBy !== 'id') {
            $query->orderBy('id', $sortDir);
        }

        return $this->catalogCache->page(
            $query->cursorPaginate($perPage, ['*'], 'cursor', $cursor),
            ProductResource::class
        );
    }

    public function show(Product $product): array
    {
        $key = $this->catalogCache->key('products:show', [$product->id]);

        return $this->catalogCache->remember($key, fn (): array => ProductResource::make($product->load('category'))->resolve());
    }

    public function create(array $attributes, ?UploadedFile $image = null): array
    {
        $payload = Arr::except($attributes, ['image']);

        $storedPath = null;

        if ($image !== null) {
            $storedPath = $this->storeImage($image);
            $payload['image'] = $storedPath;
        }

        try {
            $product = Product::query()->create($payload);
        } catch (Throwable $exception) {
            $this->deleteImage($storedPath);

            throw $exception;
        }

        return ProductResource::make($product->load('category'))->resolve();
    }

    public function update(
        Product $product,
        array $attributes,
        ?UploadedFile $image = null,
        bool $removeImage = false
    ): array {
        $payload = Arr::except($attributes, ['image', 'remove_image']);

        if ($payload === [] && $image === null && ! $removeImage) {
            return ProductResource::make($product->load('category'))->resolve();
        }

        $oldImage = $product->image;
        $newImage = null;

        if ($image !== null) {
            $newImage = $this->storeImage($image);
            $payload['image'] = $newImage;
        } elseif ($removeImage) {
            $payload['image'] = null;
        }

        try {
            $product->update($payload);
        } catch (Throwable $exception) {
            $this->deleteImage($newImage);

            throw $exception;
        }

        if ($oldImage !== null && ($newImage !== null || $removeImage)) {
            $this->deleteImage($oldImage);
        }

        return ProductResource::make($product->load('category'))->resolve();
    }

    public function delete(Product $product): void
    {
        $product->delete();

        Log::info('Product deleted.', [
            'product_id' => $product->id,
            'actor_id' => Auth::id(),
        ]);
    }

    public function restore(Product $product): array
    {
        abort_unless($product->trashed(), 422, 'Product is not deleted.');

        $product->loadMissing('category');

        abort_unless(
            $product->category !== null,
            422,
            'Cannot restore product while its category is deleted. Restore the category first.'
        );

        $product->restore();

        Log::info('Product restored.', [
            'product_id' => $product->id,
            'actor_id' => Auth::id(),
        ]);

        return ProductResource::make($product)->resolve();
    }

    public function forceDelete(Product $product): void
    {
        abort_unless($product->trashed(), 422, 'Product is not deleted.');

        $productId = $product->id;
        $imagePath = $product->image;

        $product->forceDelete();

        if ($imagePath !== null) {
            try {
                Storage::disk($this->mediaDisk())->delete($imagePath);
            } catch (Throwable) {
                Log::warning('Unable to delete the product image.', ['path' => $imagePath]);
            }
        }

        Log::info('Product permanently deleted.', [
            'product_id' => $productId,
            'actor_id' => Auth::id(),
        ]);
    }

    private function storeImage(UploadedFile $image): string
    {
        $storedPath = $image->store($this->mediaDirectory(), $this->mediaDisk());

        if ($storedPath === false) {
            throw new RuntimeException('Unable to store product image.');
        }

        return $storedPath;
    }

    private function deleteImage(?string $path): void
    {
        if ($path !== null) {
            Storage::disk($this->mediaDisk())->delete($path);
        }
    }

    private function mediaDisk(): string
    {
        return (string) config('catalog.media.disk', 'public');
    }

    private function mediaDirectory(): string
    {
        return (string) config('catalog.media.products_directory', 'products');
    }
}
