<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->string('telegram', 100)->nullable()->index();
            $table->string('preferred_locale', 8)->default('en');
            $table->string('status', 24)->default('active')->index();
            $table->unsignedInteger('orders_count')->default(0);
            $table->decimal('total_spent_usd', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
