<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('telegram_user_id')->nullable()->unique()->after('telegram');
            $table->string('telegram_username', 100)->nullable()->index()->after('telegram_user_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('telegram_user_id')->nullable()->index()->after('customer_telegram');
            $table->string('source', 24)->default('web')->index()->after('locale');
            $table->string('idempotency_key', 64)->nullable()->unique()->after('public_access_token_hash');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('telegram_user_id')->nullable()->unique()->after('role');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('telegram_user_id')->nullable()->index()->after('telegram');
            $table->string('attachment_path', 500)->nullable()->after('message');
        });

        Schema::create('telegram_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('telegram_id')->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('username', 100)->nullable()->index();
            $table->string('first_name', 120)->nullable();
            $table->string('last_name', 120)->nullable();
            $table->string('language_code', 16)->nullable();
            $table->string('preferred_locale', 8)->default('en');
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_email', 255)->nullable();
            $table->string('contact_telegram', 100)->nullable();
            $table->string('state', 64)->nullable();
            $table->json('state_payload')->nullable();
            $table->json('nav_stack')->nullable();
            $table->unsignedBigInteger('last_bot_message_id')->nullable();
            $table->timestamp('last_active_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('telegram_cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_user_id')->constrained('telegram_users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('region_confirmed')->default(false);
            $table->json('customer_fields')->nullable();
            $table->timestamps();

            $table->unique(['telegram_user_id', 'product_id']);
        });

        Schema::create('telegram_analytics_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('telegram_id')->nullable()->index();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('channel', 16)->default('bot')->index();
            $table->string('event_name', 64)->index();
            $table->string('locale', 8)->default('en');
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_analytics_events');
        Schema::dropIfExists('telegram_cart_items');
        Schema::dropIfExists('telegram_users');

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropIndex(['telegram_user_id']);
            $table->dropColumn(['telegram_user_id', 'attachment_path']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telegram_user_id']);
            $table->dropColumn(['telegram_user_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropIndex(['telegram_user_id']);
            $table->dropIndex(['source']);
            $table->dropColumn(['telegram_user_id', 'source', 'idempotency_key']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['telegram_user_id']);
            $table->dropIndex(['telegram_username']);
            $table->dropColumn(['telegram_user_id', 'telegram_username']);
        });
    }
};
