<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait Searchable
{
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        if (! filled($term)) {
            return;
        }

        $pattern = '%'.Str::replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::trim($term)).'%';

        $query->where(fn (Builder $builder): Builder => $builder
            ->whereRaw("name like ? escape '!'", [$pattern])
            ->orWhereRaw("description like ? escape '!'", [$pattern])
        );
    }
}
