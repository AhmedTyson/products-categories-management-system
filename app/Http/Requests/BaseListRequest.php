<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

abstract class BaseListRequest extends FormRequest
{
    protected const SORTABLE = [];

    protected const DEFAULT_SORT = 'id';

    protected const TRASHED_SORT = 'deleted_at';

    protected function commonRules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(static::SORTABLE)],
            'sort_dir' => ['sometimes', 'nullable', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:'.config('catalog.pagination.max_per_page', 100)],
            'cursor' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function sortBy(): string
    {
        return (string) ($this->input('sort_by') ?: $this->defaultSort());
    }

    public function sortDirection(): string
    {
        return $this->input('sort_dir') === 'asc' ? 'asc' : 'desc';
    }

    public function perPage(): int
    {
        return $this->integer('per_page', (int) config('catalog.pagination.default_per_page', 15));
    }

    public function filters(): array
    {
        return Arr::except($this->validated(), ['cursor', 'sort_by', 'sort_dir', 'per_page']);
    }

    public function cursor(): ?Cursor
    {
        if (blank($this->query('cursor'))) {
            return null;
        }

        $cursor = Cursor::fromEncoded((string) $this->query('cursor'));
        $parameters = $cursor === null ? [] : array_diff_key($cursor->toArray(), ['_pointsToNextItems' => null]);

        $isDecodable = $cursor !== null;
        $columnsMatch = array_keys($parameters) === $this->cursorColumns();
        $valuesAreFlat = array_filter($parameters, fn (mixed $value): bool => ! is_scalar($value) && $value !== null) === [];

        if (! $isDecodable || ! $columnsMatch || ! $valuesAreFlat) {
            throw ValidationException::withMessages([
                'cursor' => 'The cursor does not match the requested sort.',
            ]);
        }

        return $cursor;
    }

    protected function defaultSort(): string
    {
        return $this->routeIs('*.trashed') ? static::TRASHED_SORT : static::DEFAULT_SORT;
    }

    protected function cursorColumns(): array
    {
        return array_values(array_unique([$this->sortBy(), 'id']));
    }
}
