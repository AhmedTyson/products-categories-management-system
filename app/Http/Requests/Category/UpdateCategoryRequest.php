<?php

namespace App\Http\Requests\Category;

use App\Rules\AvailableCategoryName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category?->id)->whereNull('deleted_at'), new AvailableCategoryName()],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
