<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\DeliveryMode;
use App\Enums\OrderStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\TelegramUser;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use App\Services\Telegram\TelegramInitDataValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramSecurityAndInitDataTest extends TestCase
{
    use RefreshDatabase;

    private string $botToken = '123456:TEST_BOT_TOKEN_SECRET';
    private string $webhookSecret = 'super_secret_webhook_token_12345';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => $this->botToken,
            'telegram.webhook_secret' => $this->webhookSecret,
            'telegram.init_data_ttl_seconds' => 3600,
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 101]])]);
    }

    public function test_init_data_validation_accepts_valid_and_rejects_tampered_or_expired(): void
    {
        $validator = new TelegramInitDataValidator();
        $user = ['id' => 555001, 'first_name' => 'Alice', 'username' => 'alice_tg', 'language_code' => 'ru'];

        $valid = TelegramInitDataValidator::signForTesting($user, $this->botToken);
        $parsed = $validator->validate($valid);
        $this->assertNotNull($parsed);
        $this->assertSame(555001, (int) $parsed['user']['id']);

        // Tampered payload
        $tampered = str_replace('Alice', 'Mallory', $valid);
        $this->assertNull($validator->validate($tampered));

        // Expired payload
        $expired = TelegramInitDataValidator::signForTesting($user, $this->botToken, time() - 7200);
        $this->assertNull($validator->validate($expired));

        // Mini App API rejects missing / invalid initData
        $this->getJson('/api/v1/tg/bootstrap')->assertStatus(401);
        $this->withHeaders(['X-Telegram-Init-Data' => $tampered])
            ->getJson('/api/v1/tg/bootstrap')
            ->assertStatus(401);

        // Valid initData succeeds and auto-detects Russian locale
        $this->withHeaders(['X-Telegram-Init-Data' => $valid])
            ->getJson('/api/v1/tg/bootstrap')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('user.locale', 'ru');
    }

    public function test_webhook_enforces_secret_token_and_deduplicates_update_id(): void
    {
        $payload = [
            'update_id' => 9001,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 777001, 'first_name' => 'Bob', 'language_code' => 'en'],
                'text' => '/start',
            ],
        ];

        $this->postJson('/api/v1/webhooks/telegram', $payload)->assertStatus(403);
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'wrong_secret'])
            ->postJson('/api/v1/webhooks/telegram', $payload)
            ->assertStatus(403);

        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => $this->webhookSecret])
            ->postJson('/api/v1/webhooks/telegram', $payload)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => $this->webhookSecret])
            ->postJson('/api/v1/webhooks/telegram', $payload)
            ->assertOk()
            ->assertJson(['ok' => true, 'duplicate' => true]);
    }

    public function test_cross_user_order_access_is_blocked_and_email_lookup_never_exposes_codes(): void
    {
        $category = Category::create([
            'slug' => 'psn',
            'name' => ['en' => 'PSN'],
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'PSN-US-25',
            'slug' => 'psn-us-25',
            'name' => ['en' => 'PSN $25 US'],
            'description' => ['en' => 'US gift card'],
            'region' => 'US',
            'price_usd' => 25.00,
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);
        $inv = app(DigitalInventoryService::class)->addCode($product, 'SECRET-PSN-KEY-9999');

        $ownerCustomer = Customer::create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'telegram_user_id' => 111001,
            'status' => CustomerStatus::Active,
        ]);
        $created = app(OrderService::class)->createOrder($ownerCustomer, [
            ['product_id' => $product->id, 'quantity' => 1],
        ]);
        /** @var Order $order */
        $order = $created['order'];
        $token = $created['public_token'];
        $order->update(['telegram_user_id' => null]); // unlinked web order initially

        // Deliver the code manually to simulate delivered order
        $item = $order->items()->first();
        $inv->update(['order_item_id' => $item->id, 'status' => 'delivered', 'delivered_at' => now()]);
        $order->update(['status' => OrderStatus::Delivered, 'payment_status' => 'paid', 'delivery_status' => 'delivered']);

        $otherInit = TelegramInitDataValidator::signForTesting(['id' => 222002, 'first_name' => 'Eve'], $this->botToken);

        // Other user cannot view order or reveal codes
        $this->withHeaders(['X-Telegram-Init-Data' => $otherInit])
            ->getJson("/api/v1/tg/orders/{$order->order_number}")
            ->assertStatus(404);

        $this->withHeaders(['X-Telegram-Init-Data' => $otherInit])
            ->postJson("/api/v1/tg/orders/{$order->order_number}/reveal-codes")
            ->assertStatus(404);

        // Email-only lookup returns status only, NO codes, does NOT link order
        $emailResp = $this->withHeaders(['X-Telegram-Init-Data' => $otherInit])
            ->postJson('/api/v1/tg/orders/lookup', [
                'order_number' => $order->order_number,
                'email' => 'owner@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('mode', 'email_status_only')
            ->assertJsonPath('order.codes_locked', true);
        $this->assertStringNotContainsString('SECRET-PSN-KEY-9999', $emailResp->getContent());
        $this->assertNull($order->fresh()->telegram_user_id);

        // Token-based lookup securely links order and writes audit log
        $ownerInit = TelegramInitDataValidator::signForTesting(['id' => 111001, 'first_name' => 'Owner'], $this->botToken);
        $this->withHeaders(['X-Telegram-Init-Data' => $ownerInit])
            ->postJson('/api/v1/tg/orders/lookup', [
                'order_number' => $order->order_number,
                'token' => $token,
            ])
            ->assertOk()
            ->assertJsonPath('mode', 'token_linked');

        $this->assertSame(111001, (int) $order->fresh()->telegram_user_id);
        $this->assertTrue(AuditLog::query()->where('action', 'order.telegram_linked')->exists());

        // Now linked owner can reveal code securely and it is audited
        $this->withHeaders(['X-Telegram-Init-Data' => $ownerInit])
            ->postJson("/api/v1/tg/orders/{$order->order_number}/reveal-codes")
            ->assertOk()
            ->assertJsonPath('codes.0.code', 'SECRET-PSN-KEY-9999');
        $this->assertTrue(AuditLog::query()->where('action', 'digital_inventory.revealed')->exists());
    }

    public function test_miniapp_uses_telegram_frame_ancestors_csp_while_storefront_keeps_x_frame_options(): void
    {
        $miniAppResp = $this->get('/tg-app')->assertOk();
        $this->assertStringContainsString('web.telegram.org', (string) $miniAppResp->headers->get('Content-Security-Policy'));
        $this->assertNull($miniAppResp->headers->get('X-Frame-Options'));

        $storeResp = $this->get('/en');
        $this->assertSame('SAMEORIGIN', $storeResp->headers->get('X-Frame-Options'));
    }
}
