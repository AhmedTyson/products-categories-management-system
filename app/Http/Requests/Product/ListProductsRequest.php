<?php

namespace App\Http\Requests\Product;

use App\Http\Requests\BaseListRequest;
use Illuminate\Validation\Rule;

class ListProductsRequest extends BaseListRequest
{
    protected const SORTABLE = ['id', 'name', 'price', 'stock_quantity', 'created_at'];

    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'category_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'min_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'max_price' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
                Rule::when($this->filled('min_price') && is_numeric($this->input('min_price')), ['gte:min_price']),
            ],
            'in_stock' => ['sometimes', 'nullable', 'boolean'],
        ]);
    }
}
