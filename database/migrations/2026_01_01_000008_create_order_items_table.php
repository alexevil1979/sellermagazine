<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->json('product_name_snapshot');
            $table->string('sku_snapshot', 64);
            $table->string('region_snapshot', 64);
            $table->string('denomination_snapshot', 64)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price_usd', 10, 2);
            $table->decimal('total_price_usd', 12, 2);
            $table->string('delivery_mode', 16);
            $table->unsignedInteger('delivered_quantity')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
