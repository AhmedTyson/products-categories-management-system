<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CategorySeeder extends Seeder
{
    
    public function run(): void
    {
        foreach (File::json(database_path('seeders/data/categories.json')) as $category) {
            if (Category::query()->withTrashed()->where('name', $category['name'])->exists()) {
                continue;
            }

            Category::factory()->create([
                'name' => $category['name'],
                'description' => $category['description'],
            ]);
        }
    }
}
