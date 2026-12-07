<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator as CursorPaginatorContract;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CatalogCache
{
    private const VERSION_KEY = 'catalog:version';

    public function remember(string $key, Closure $resolver): array
    {
        $window = [
            now()->addMinutes((int) config('catalog.cache.fresh', 5)),
            now()->addMinutes((int) config('catalog.cache.stale', 15)),
        ];

        return Cache::flexible(
            'catalog:v'.(int) Cache::get(self::VERSION_KEY, 0).':'.$key,
            $window,
            fn (): array => $this->plain($resolver()),
        );
    }

    
    private function plain(array $value): array
    {
        return json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    public function key(string $entity, array $parts): string
    {
        return $entity.':'.md5((string) json_encode($parts));
    }

    public function page(CursorPaginatorContract $page, string $resource): array
    {
        $meta = array_diff_key($page->toArray(), ['data' => null]);

        foreach (['path', 'next_page_url', 'prev_page_url'] as $key) {
            if (isset($meta[$key])) {
                $meta[$key] = str_replace(url('/'), '', (string) $meta[$key]);
            }
        }

        return [
            'data' => $resource::collection($page->getCollection())->resolve(),
            'meta' => $meta,
        ];
    }

    public function invalidate(): void
    {
        DB::afterCommit(function (): void {
            if (Cache::increment(self::VERSION_KEY) === false) {
                Cache::forever(self::VERSION_KEY, 1);
            }
        });
    }
}
