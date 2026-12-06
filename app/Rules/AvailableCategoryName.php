<?php

namespace App\Rules;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailableCategoryName implements ValidationRule
{
    
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Category::onlyTrashed()->where('name', $value)->exists()) {
            $fail('A deleted category already uses this name. Restore that category instead of creating a new one.');
        }
    }
}
