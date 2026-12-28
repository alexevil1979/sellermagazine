<?php

use Database\Seeders\PaymentGatewaysSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_gateways')) {
            Schema::create('payment_gateways', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->string('name', 255);
                $table->boolean('enabled')->default(false)->index();
                $table->boolean('test_mode')->default(false);
                $table->integer('sort_order')->default(100)->index();
                $table->decimal('min_amount_usd', 12, 2)->default(0);
                $table->decimal('extra_commission_percent', 5, 2)->default(0);
                $table->text('config')->nullable();
                $table->timestamps();
            });
        }

        if (\App\Models\PaymentGateway::query()->count() === 0) {
            (new PaymentGatewaysSeeder())->run();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
