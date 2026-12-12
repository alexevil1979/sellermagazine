<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('provider', 32)->default('fk_merchant')->index();
            $table->string('provider_transaction_id', 128)->nullable()->unique();
            $table->string('idempotency_key', 128)->unique();
            $table->decimal('amount_usd', 12, 2);
            $table->decimal('fee_usd', 10, 2)->nullable();
            $table->string('currency', 8)->default('USD');
            $table->string('status', 32)->default('pending')->index();
            $table->text('payment_url')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
