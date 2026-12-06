<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Observers\CatalogCacheObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[ObservedBy(CatalogCacheObserver::class)]
class Product extends Model
{
    use HasFactory, SoftDeletes, Searchable;

    protected $fillable = ['name', 'description', 'price', 'stock_quantity', 'image', 'category_id'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'category_id' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->image === null) {
                return null;
            }

            return Storage::disk((string) config('catalog.media.disk', 'public'))->url($this->image);
        });
    }

    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $search = ($filters['search'] ?? null);
        $categoryId = ($filters['category_id'] ?? null);
        $minPrice = ($filters['min_price'] ?? null);
        $maxPrice = ($filters['max_price'] ?? null);
        $inStock = ($filters['in_stock'] ?? null);

        $query
            ->when(filled($search), function (Builder $builder) use ($search): void {
                $builder->search((string) $search);
            })
            ->when(filled($categoryId), fn (Builder $builder): Builder => $builder->where('category_id', (int) $categoryId))
            ->when(filled($minPrice), fn (Builder $builder): Builder => $builder->where('price', '>=', (float) $minPrice))
            ->when(filled($maxPrice), fn (Builder $builder): Builder => $builder->where('price', '<=', (float) $maxPrice))
            ->when(filled($inStock), fn (Builder $builder): Builder => $builder->where('stock_quantity', $inStock ? '>' : '=', 0));
    }
}
