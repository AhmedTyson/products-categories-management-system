<?php

namespace App\Observers;

use App\Services\CatalogCache;
use Illuminate\Database\Eloquent\Model;

class CatalogCacheObserver
{
    public function __construct(
        private readonly CatalogCache $catalog
    ) {}

    public function saved(Model $model): void
    {
        $this->catalog->invalidate();
    }

    public function deleted(Model $model): void
    {
        $this->catalog->invalidate();
    }

    public function restored(Model $model): void
    {
        $this->catalog->invalidate();
    }

    public function forceDeleted(Model $model): void
    {
        $this->catalog->invalidate();
    }
}
