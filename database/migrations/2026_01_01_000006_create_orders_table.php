<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('customer_email')->index();
            $table->string('customer_telegram', 100)->nullable();
            $table->string('status', 32)->default('new')->index();
            $table->string('payment_status', 32)->default('pending')->index();
            $table->string('delivery_status', 32)->default('pending')->index();
            $table->decimal('subtotal_usd', 12, 2);
            $table->decimal('total_usd', 12, 2);
            $table->string('currency', 8)->default('USD');
            $table->string('fkwallet_payment_id', 128)->nullable()->index();
            $table->string('public_access_token_hash', 64)->unique();
            $table->string('locale', 8)->default('en');
            $table->string('client_ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
