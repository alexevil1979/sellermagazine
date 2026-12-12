<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('sku', 64)->unique();
            $table->string('slug', 160)->unique();
            $table->json('name');
            $table->json('description');
            $table->json('activation_instructions')->nullable();
            $table->string('region', 64)->index();
            $table->json('region_restrictions')->nullable();
            $table->string('denomination', 64)->nullable();
            $table->decimal('price_usd', 10, 2);
            $table->decimal('cost_usd', 10, 2)->nullable();
            $table->string('delivery_mode', 16)->default('auto')->index();
            $table->boolean('manual_in_stock')->default(false);
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
