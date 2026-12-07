<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ProductSeeder extends Seeder
{
    
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'name');

        foreach (File::json(database_path('seeders/data/products.json')) as $item) {
            $categoryId = $categories->get($item['category']);

            if ($categoryId === null) {
                continue;
            }

            if (Product::query()->withTrashed()->where('name', $item['name'])->exists()) {
                continue;
            }

            Product::factory()->create([
                'category_id' => $categoryId,
                'name' => $item['name'],
                'description' => $item['description'],
                'price' => $item['price'],
                'stock_quantity' => $item['stock'],
                'image' => null,
            ]);
        }
    }
}
