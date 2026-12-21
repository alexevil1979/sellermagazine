<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Delivery\DigitalDeliveryService;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Telegram\TelegramInitDataValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramCommerceAndDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private string $botToken = '888:COMMERCE_TOKEN';
    private array $tgMessages = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => $this->botToken,
            'fkwallet.mode' => 'fk_merchant',
            'fkwallet.verify_ip' => false,
            'fkwallet.freekassa.shop_id' => '77777',
            'fkwallet.freekassa.secret_word_1' => 'secret_one',
            'fkwallet.freekassa.secret_word_2' => 'secret_two',
            'fkwallet.freekassa.api_key' => '',
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'api.telegram.org')) {
                $this->tgMessages[] = $request->data();

                return Http::response(['ok' => true, 'result' => ['message_id' => 99]], 200);
            }

            return Http::response(['ok' => true], 200);
        });
    }

    public function test_miniapp_instant_delivery_via_verified_webhook_is_idempotent_and_never_leaks_code_in_chat(): void
    {
        $cat = Category::create(['slug' => 'apple', 'name' => ['en' => 'Apple'], 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'sku' => 'APL-20',
            'slug' => 'apple-20',
            'name' => ['en' => 'Apple Gift Card $20'],
            'description' => ['en' => 'Apple code'],
            'region' => 'US',
            'price_usd' => 20.00,
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);
        app(DigitalInventoryService::class)->addCode($prod, 'APPLE-TOP-SECRET-777');

        $initA = TelegramInitDataValidator::signForTesting(['id' => 500001, 'first_name' => 'BuyerA'], $this->botToken);
        $initB = TelegramInitDataValidator::signForTesting(['id' => 500002, 'first_name' => 'BuyerB'], $this->botToken);

        // Concurrent user isolation: BuyerA adds item, BuyerB cart stays empty
        $this->withHeaders(['X-Telegram-Init-Data' => $initA])
            ->postJson('/api/v1/tg/cart/items', ['product_id' => $prod->id, 'quantity' => 1])
            ->assertOk()
            ->assertJsonPath('data.item_count', 1);

        $this->withHeaders(['X-Telegram-Init-Data' => $initB])
            ->getJson('/api/v1/tg/cart')
            ->assertOk()
            ->assertJsonPath('data.item_count', 0);

        // Idempotent checkout
        $checkoutPayload = [
            'name' => 'Buyer A',
            'email' => 'buyera@example.com',
            'region_confirmed' => true,
            'accept_terms' => true,
            'idempotency_key' => 'same-key-123',
        ];
        $first = $this->withHeaders(['X-Telegram-Init-Data' => $initA])
            ->postJson('/api/v1/tg/checkout', $checkoutPayload)
            ->assertStatus(201);
        $orderNumber = $first->json('order.order_number');
        $this->assertStringContainsString('pay.fk.money', (string) $first->json('payment_url'));

        $second = $this->withHeaders(['X-Telegram-Init-Data' => $initA])
            ->postJson('/api/v1/tg/checkout', $checkoutPayload)
            ->assertOk()
            ->assertJsonPath('duplicate_prevented', true)
            ->assertJsonPath('order.order_number', $orderNumber);

        $this->assertSame(1, Order::query()->count());

        // Verified FKWallet webhook triggers Instant Delivery
        $sign = md5("77777:20.00:secret_two:{$orderNumber}");
        $webhookPayload = [
            'MERCHANT_ID' => '77777',
            'AMOUNT' => '20.00',
            'MERCHANT_ORDER_ID' => $orderNumber,
            'intid' => 'FK-TX-5001',
            'SIGN' => $sign,
        ];

        $this->tgMessages = [];
        $this->post('/api/v1/webhooks/fkwallet', $webhookPayload)->assertOk()->assertSee('YES');
        $this->post('/api/v1/webhooks/fkwallet', $webhookPayload)->assertOk()->assertSee('YES'); // duplicate ignored

        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $this->assertSame(OrderStatus::Delivered, $order->status);

        // Plaintext code MUST NOT appear in any Telegram chat notification
        foreach ($this->tgMessages as $msg) {
            $this->assertStringNotContainsString('APPLE-TOP-SECRET-777', (string) ($msg['text'] ?? ''));
        }

        // Only BuyerA can reveal code via authenticated Mini App API
        $this->withHeaders(['X-Telegram-Init-Data' => $initB])
            ->postJson("/api/v1/tg/orders/{$orderNumber}/reveal-codes")
            ->assertStatus(404);

        $this->withHeaders(['X-Telegram-Init-Data' => $initA])
            ->postJson("/api/v1/tg/orders/{$orderNumber}/reveal-codes")
            ->assertOk()
            ->assertJsonPath('codes.0.code', 'APPLE-TOP-SECRET-777');
    }

    public function test_manual_delivery_product_never_claims_instant_and_notifies_on_completion(): void
    {
        $cat = Category::create(['slug' => 'chatgpt', 'name' => ['en' => 'ChatGPT'], 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'sku' => 'GPT-MANUAL-1',
            'slug' => 'gpt-manual-1',
            'name' => ['en' => 'ChatGPT Plus Manual'],
            'description' => ['en' => 'Manual activation'],
            'region' => 'Global',
            'price_usd' => 22.00,
            'delivery_mode' => DeliveryMode::Manual,
            'manual_in_stock' => true,
            'is_active' => true,
        ]);

        $init = TelegramInitDataValidator::signForTesting(['id' => 600001, 'first_name' => 'ManualBuyer'], $this->botToken);
        $resp = $this->withHeaders(['X-Telegram-Init-Data' => $init])
            ->postJson('/api/v1/tg/checkout', [
                'product_id' => $prod->id,
                'quantity' => 1,
                'name' => 'Manual Buyer',
                'email' => 'manual@example.com',
                'region_confirmed' => true,
                'accept_terms' => true,
            ])
            ->assertStatus(201);

        $orderNumber = $resp->json('order.order_number');
        $sign = md5("77777:22.00:secret_two:{$orderNumber}");

        $this->tgMessages = [];
        $this->post('/api/v1/webhooks/fkwallet', [
            'MERCHANT_ID' => '77777',
            'AMOUNT' => '22.00',
            'MERCHANT_ORDER_ID' => $orderNumber,
            'intid' => 'FK-TX-6001',
            'SIGN' => $sign,
        ])->assertOk();

        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $this->assertSame(OrderStatus::ManualReview, $order->status);

        $buyerTexts = collect($this->tgMessages)
            ->where('chat_id', '600001')
            ->pluck('text')
            ->implode("\n");
        $this->assertStringContainsString('manual operator processing', strtolower($buyerTexts));
        $this->assertStringNotContainsString('instant delivery now', strtolower($buyerTexts));

        // Operator completes manual delivery
        $admin = User::create([
            'name' => 'Operator',
            'email' => 'op@example.com',
            'password' => 'password123',
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        $this->tgMessages = [];
        app(DigitalDeliveryService::class)->manualDeliverItem(
            $order->items()->firstOrFail(),
            null,
            'GPT-MANUAL-DELIVERED-CODE',
            $admin,
            'Verified and delivered'
        );

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $completionMsgs = collect($this->tgMessages)->where('chat_id', '600001')->pluck('text')->implode("\n");
        $this->assertStringContainsString('Order Ready', $completionMsgs);
        $this->assertStringNotContainsString('GPT-MANUAL-DELIVERED-CODE', $completionMsgs);
    }
}
