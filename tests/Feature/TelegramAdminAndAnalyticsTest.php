<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\DeliveryMode;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\TelegramAnalyticsEvent;
use App\Models\User;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use App\Services\Telegram\TelegramAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramAdminAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private string $webhookSecret = 'admin_test_secret_12345';
    private array $sentMessages = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => '555:ADMIN_TOKEN',
            'telegram.webhook_secret' => $this->webhookSecret,
            'telegram.admin_ids' => [999001],
        ]);

        Http::fake(function ($request) {
            $this->sentMessages[] = $request->data();

            return Http::response(['ok' => true, 'result' => ['message_id' => 77]], 200);
        });
    }

    public function test_non_admin_is_blocked_and_authorized_admin_is_audited_without_code_exposure(): void
    {
        $admin = User::create([
            'name' => 'TG Admin',
            'email' => 'tgadmin@example.com',
            'password' => 'StrongPass123!',
            'role' => UserRole::Administrator,
            'telegram_user_id' => 999001,
            'is_active' => true,
        ]);

        $cat = Category::create(['slug' => 'xbox', 'name' => ['en' => 'Xbox'], 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'sku' => 'XBX-10',
            'slug' => 'xbx-10',
            'name' => ['en' => 'Xbox $10'],
            'description' => ['en' => 'Xbox key'],
            'region' => 'US',
            'price_usd' => 10.00,
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);
        app(DigitalInventoryService::class)->addCode($prod, 'XBOX-NEVER-EXPOSE-999');

        $customer = Customer::create(['name' => 'C', 'email' => 'c@example.com', 'status' => CustomerStatus::Active]);
        $order = app(OrderService::class)->createOrder($customer, [['product_id' => $prod->id, 'quantity' => 1]])['order'];

        // Non-admin blocked
        $this->sentMessages = [];
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => $this->webhookSecret])
            ->postJson('/api/v1/webhooks/telegram', [
                'update_id' => 2001,
                'message' => ['message_id' => 1, 'from' => ['id' => 888002, 'first_name' => 'Guest'], 'text' => '/admin'],
            ])->assertOk();
        $this->assertStringContainsString('Access denied', json_encode($this->sentMessages));

        // Authorized admin accesses dashboard and searches order
        $this->sentMessages = [];
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => $this->webhookSecret])
            ->postJson('/api/v1/webhooks/telegram', [
                'update_id' => 2002,
                'message' => ['message_id' => 2, 'from' => ['id' => 999001, 'first_name' => 'Admin'], 'text' => '/admin'],
            ])->assertOk();
        $this->assertStringContainsString('Admin Console', json_encode($this->sentMessages));
        $this->assertTrue(AuditLog::query()->where('action', 'telegram_admin.dashboard_viewed')->where('user_id', $admin->id)->exists());

        $this->sentMessages = [];
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => $this->webhookSecret])
            ->postJson('/api/v1/webhooks/telegram', [
                'update_id' => 2003,
                'callback_query' => ['id' => 'adm1', 'from' => ['id' => 999001, 'first_name' => 'Admin'], 'message' => ['message_id' => 77], 'data' => 'adm:search'],
            ])->assertOk();
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => $this->webhookSecret])
            ->postJson('/api/v1/webhooks/telegram', [
                'update_id' => 2004,
                'message' => ['message_id' => 3, 'from' => ['id' => 999001, 'first_name' => 'Admin'], 'text' => $order->order_number],
            ])->assertOk();

        $out = json_encode($this->sentMessages);
        $this->assertStringContainsString($order->order_number, $out);
        $this->assertStringNotContainsString('XBOX-NEVER-EXPOSE-999', $out);
        $this->assertTrue(AuditLog::query()->where('action', 'telegram_admin.order_searched')->exists());
    }

    public function test_analytics_sanitizes_sensitive_metadata_and_computes_funnel(): void
    {
        $analytics = app(TelegramAnalyticsService::class);
        $analytics->track('bot_start', 123, 'bot', 'en');
        $analytics->track('product_view', 123, 'miniapp', 'en', ['product_id' => 1], [
            'sku' => 'PSN-10',
            'secret_code' => 'SHOULD_BE_STRIPPED',
            'customer_email' => 'hidden@example.com',
            'access_token' => 'STRIP_ME',
        ]);
        $analytics->track('order_created', 123, 'miniapp', 'en', ['order_id' => 1]);
        $analytics->track('payment_confirmed', 123, 'system', 'en', ['order_id' => 1]);

        $ev = TelegramAnalyticsEvent::query()->where('event_name', 'product_view')->firstOrFail();
        $this->assertSame('PSN-10', $ev->metadata['sku']);
        $this->assertArrayNotHasKey('secret_code', $ev->metadata);
        $this->assertArrayNotHasKey('customer_email', $ev->metadata);
        $this->assertArrayNotHasKey('access_token', $ev->metadata);

        $funnel = $analytics->funnelSummary(30);
        $this->assertSame(1, $funnel['bot_start']);
        $this->assertSame(1, $funnel['product_view']);
        $this->assertSame(100.0, $funnel['conversion_view_to_order']);
        $this->assertSame(100.0, $funnel['conversion_order_to_paid']);
    }
}
