<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->string('image')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['deleted_at', 'id']);
            $table->index(['deleted_at', 'name', 'id']);
            $table->index(['deleted_at', 'price', 'id']);
            $table->index(['deleted_at', 'stock_quantity', 'id']);
            $table->index(['deleted_at', 'category_id', 'price', 'id']);
            $table->index(['deleted_at', 'created_at', 'id']);
            $table->index(['category_id', 'deleted_at', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
