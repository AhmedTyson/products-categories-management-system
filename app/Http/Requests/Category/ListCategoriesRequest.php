<?php

namespace App\Http\Requests\Category;

use App\Http\Requests\BaseListRequest;

class ListCategoriesRequest extends BaseListRequest
{
    protected const SORTABLE = ['id', 'name', 'created_at'];

    public function rules(): array
    {
        return $this->commonRules();
    }
}
