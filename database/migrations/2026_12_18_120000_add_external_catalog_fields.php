<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('categories')->nullOnDelete();
            $table->string('external_provider', 32)->nullable()->after('parent_id')->index();
            $table->string('external_id', 64)->nullable()->after('external_provider');
            $table->string('logo_url', 500)->nullable()->after('icon');

            $table->unique(['external_provider', 'external_id'], 'categories_external_provider_id_unique');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('external_provider', 32)->nullable()->after('supplier_id')->index();
            $table->string('external_id', 64)->nullable()->after('external_provider');
            $table->string('external_category_id', 64)->nullable()->after('external_id');
            $table->string('image_url', 500)->nullable()->after('image_path');
            $table->string('external_price_currency', 8)->nullable()->after('cost_usd');
            $table->decimal('external_price_raw', 12, 2)->nullable()->after('external_price_currency');
            $table->string('price_type', 16)->default('FIXED')->after('external_price_raw');
            $table->decimal('min_amount', 12, 2)->nullable()->after('price_type');
            $table->decimal('max_amount', 12, 2)->nullable()->after('min_amount');
            $table->json('required_fields')->nullable()->after('max_amount');
            $table->decimal('markup_percent_override', 6, 2)->nullable()->after('required_fields');
            $table->timestamp('last_synced_at')->nullable()->after('markup_percent_override')->index();

            $table->unique(['external_provider', 'external_id'], 'products_external_provider_id_unique');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->json('customer_fields')->nullable()->after('delivered_quantity');
            $table->string('external_order_id', 128)->nullable()->after('customer_fields')->index();
            $table->string('external_status', 32)->nullable()->after('external_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['external_order_id']);
            $table->dropColumn(['customer_fields', 'external_order_id', 'external_status']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_external_provider_id_unique');
            $table->dropIndex(['external_provider']);
            $table->dropIndex(['last_synced_at']);
            $table->dropColumn([
                'external_provider',
                'external_id',
                'external_category_id',
                'image_url',
                'external_price_currency',
                'external_price_raw',
                'price_type',
                'min_amount',
                'max_amount',
                'required_fields',
                'markup_percent_override',
                'last_synced_at',
            ]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique('categories_external_provider_id_unique');
            $table->dropConstrainedForeignId('parent_id');
            $table->dropIndex(['external_provider']);
            $table->dropColumn(['external_provider', 'external_id', 'logo_url']);
        });
    }
};
