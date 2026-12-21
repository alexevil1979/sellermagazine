<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DigitalInventory;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use App\Services\Payments\FKWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FKWalletIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderWithInventory(int $codeCount = 2): array
    {
        $category = Category::firstOrCreate(
            ['slug' => 'psn'],
            [
                'name' => ['en' => 'PSN'],
                'is_active' => true,
            ]
        );

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'PSN-FK-' . uniqid(),
            'slug' => 'psn-fk-' . uniqid(),
            'name' => ['en' => 'PSN $25'],
            'description' => ['en' => 'Desc'],
            'region' => 'US',
            'price_usd' => '25.00',
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);

        $inv = app(DigitalInventoryService::class);
        for ($i = 1; $i <= $codeCount; $i++) {
            $inv->addCode($product, "FK-KEY-{$product->id}-{$i}");
        }

        $customer = Customer::firstOrCreate(
            ['email' => 'fkbuyer@example.test'],
            ['name' => 'FK Buyer']
        );

        return app(OrderService::class)->createOrder(
            $customer,
            [['product_id' => $product->id, 'quantity' => 1]],
        );
    }

    public function test_fk_merchant_creates_payment_and_return_url_never_marks_paid(): void
    {
        config([
            'fkwallet.mode' => 'fk_merchant',
            'fkwallet.freekassa.shop_id' => '12345',
            'fkwallet.freekassa.api_key' => 'test_fk_api_key',
            'fkwallet.freekassa.secret_word_1' => 'sec1',
            'fkwallet.freekassa.secret_word_2' => 'sec2',
        ]);

        Http::fake([
            'https://api.fk.life/v1/orders/create' => Http::response([
                'type' => 'success',
                'orderId' => 998877,
                'location' => 'https://pay.fk.money/pay/998877',
            ], 200),
        ]);

        $created = $this->createOrderWithInventory();
        $order = $created['order'];
        $token = $created['public_token'];

        $response = $this->post("/en/orders/{$order->order_number}/pay", ['token' => $token]);
        $response->assertRedirect('https://pay.fk.money/pay/998877');

        $order->refresh();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame('998877', $order->fkwallet_payment_id);

        // Client redirect back to success URL MUST NOT confirm payment
        $this->get("/en/payment/return/success?MERCHANT_ORDER_ID={$order->order_number}")
            ->assertRedirect('/en/order-lookup');

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, Payment::firstOrFail()->status);
    }

    public function test_webhook_rejects_untrusted_ip_bad_signature_and_underpayment(): void
    {
        config([
            'fkwallet.mode' => 'fk_merchant',
            'fkwallet.verify_ip' => true,
            'fkwallet.allowed_ips' => ['168.119.157.136'],
            'fkwallet.freekassa.shop_id' => '12345',
            'fkwallet.freekassa.secret_word_2' => 'sec2',
        ]);

        $created = $this->createOrderWithInventory();
        $order = $created['order'];

        // 1. Untrusted IP -> 403
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post('/api/v1/webhooks/fkwallet', [
                'MERCHANT_ID' => '12345',
                'AMOUNT' => '25.00',
                'MERCHANT_ORDER_ID' => $order->order_number,
                'SIGN' => 'fake',
            ])->assertStatus(403);

        // 2. Bad signature from trusted IP -> 400
        $this->withServerVariables(['REMOTE_ADDR' => '168.119.157.136'])
            ->post('/api/v1/webhooks/fkwallet', [
                'MERCHANT_ID' => '12345',
                'AMOUNT' => '25.00',
                'MERCHANT_ORDER_ID' => $order->order_number,
                'SIGN' => 'wrong_md5_sign',
            ])->assertStatus(400);

        // 3. Valid signature but underpaid amount -> 400
        $underpaidSign = md5("12345:10.00:sec2:{$order->order_number}");
        $this->withServerVariables(['REMOTE_ADDR' => '168.119.157.136'])
            ->post('/api/v1/webhooks/fkwallet', [
                'MERCHANT_ID' => '12345',
                'AMOUNT' => '10.00',
                'intid' => 'TX-UNDER-1',
                'MERCHANT_ORDER_ID' => $order->order_number,
                'SIGN' => $underpaidSign,
            ])->assertStatus(400);

        $this->assertSame(OrderStatus::New, $order->fresh()->status);
    }

    public function test_valid_freekassa_webhook_marks_paid_delivers_once_and_ignores_duplicates(): void
    {
        Mail::fake();

        config([
            'fkwallet.mode' => 'fk_merchant',
            'fkwallet.verify_ip' => true,
            'fkwallet.allowed_ips' => ['168.119.157.136'],
            'fkwallet.freekassa.shop_id' => '12345',
            'fkwallet.freekassa.secret_word_2' => 'sec2',
        ]);

        $created = $this->createOrderWithInventory(2);
        $order = $created['order'];

        $payload = [
            'MERCHANT_ID' => '12345',
            'AMOUNT' => '25.00',
            'intid' => 'FK-TX-777001',
            'MERCHANT_ORDER_ID' => $order->order_number,
            'SIGN' => md5("12345:25.00:sec2:{$order->order_number}"),
        ];

        $first = $this->withServerVariables(['REMOTE_ADDR' => '168.119.157.136'])
            ->post('/api/v1/webhooks/fkwallet', $payload);
        $first->assertStatus(200);
        $this->assertSame('YES', $first->getContent());

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(1, DigitalInventory::where('status', InventoryStatus::Delivered->value)->count());
        $this->assertSame(1, DigitalInventory::where('status', InventoryStatus::Available->value)->count());

        // Duplicate webhook must return 200 YES without assigning a second code
        $duplicate = $this->withServerVariables(['REMOTE_ADDR' => '168.119.157.136'])
            ->post('/api/v1/webhooks/fkwallet', $payload);
        $duplicate->assertStatus(200);
        $this->assertSame('YES', $duplicate->getContent());

        $this->assertSame(1, DigitalInventory::where('status', InventoryStatus::Delivered->value)->count());
        $this->assertTrue(PaymentEvent::where('event_type', 'duplicate_ignored')->exists());
    }

    public function test_fkwallet_direct_callback_and_signed_wallet_api_calls(): void
    {
        Mail::fake();

        config([
            'fkwallet.mode' => 'fkwallet_direct',
            'fkwallet.verify_ip' => true,
            'fkwallet.allowed_ips' => ['178.154.197.79'],
            'fkwallet.fkwallet.public_key' => 'pub_test_123',
            'fkwallet.fkwallet.private_key' => 'priv_secret_456',
        ]);

        $created = $this->createOrderWithInventory(1);
        $order = $created['order'];

        $callback = [
            'id' => '9001122',
            'order_id' => $order->order_number,
            'currency_id' => '2',
            'payment_system_id' => '1',
            'amount' => '25.00',
            'status' => '1',
        ];
        $sorted = $callback;
        ksort($sorted);
        $callback['sign'] = hash('sha256', implode('|', $sorted) . 'priv_secret_456');

        $res = $this->withServerVariables(['REMOTE_ADDR' => '178.154.197.79'])
            ->post('/api/v1/webhooks/fkwallet', $callback);
        $res->assertStatus(200);
        $this->assertSame('YES', $res->getContent());
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);

        // Verify GET /balance & /history signing header
        $expectedBearer = 'Bearer ' . hash('sha256', 'priv_secret_456');
        Http::fake([
            'https://api.fkwallet.io/v1/pub_test_123/balance*' => Http::response(['USD' => 150.00], 200),
            'https://api.fkwallet.io/v1/pub_test_123/history*' => Http::response(['data' => []], 200),
        ]);

        $service = app(FKWalletService::class);
        $balance = $service->getWalletBalance();
        $this->assertSame(150.00, (float) $balance['USD']);
        $service->getWalletHistory();

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', $expectedBearer));
    }

    public function test_fk_merchant_uses_sci_checkout_when_enabled_and_keeps_api_key_for_status_check(): void
    {
        Http::fake([
            'https://api.fk.life/v1/orders/create' => Http::response([
                'type' => 'error',
                'message' => 'i is required',
            ], 400),
        ]);

        // 1. use_sci_checkout => true skips /orders/create and builds signed SCI URL
        config([
            'fkwallet.mode' => 'fk_merchant',
            'fkwallet.freekassa.shop_id' => '78801',
            'fkwallet.freekassa.api_key' => 'test_fk_api_key',
            'fkwallet.freekassa.secret_word_1' => 'sec1',
            'fkwallet.freekassa.secret_word_2' => 'sec2',
            'fkwallet.freekassa.payment_system_id' => '',
            'fkwallet.freekassa.use_sci_checkout' => true,
        ]);

        $created = $this->createOrderWithInventory();
        $order = $created['order'];
        $token = $created['public_token'];

        $expectedSign = md5("78801:25.00:sec1:USD:{$order->order_number}");

        $response = $this->post("/en/orders/{$order->order_number}/pay", ['token' => $token]);
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://pay.fk.money/?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('78801', $query['m'] ?? null);
        $this->assertSame('25.00', $query['oa'] ?? null);
        $this->assertSame('USD', $query['currency'] ?? null);
        $this->assertSame($order->order_number, $query['o'] ?? null);
        $this->assertSame($expectedSign, $query['s'] ?? null);
        Http::assertNothingSent();

        // 2. Fallback to SCI when use_sci_checkout => false, payment_system_id empty, and /orders/create returns 400
        config(['fkwallet.freekassa.use_sci_checkout' => false]);
        $created2 = $this->createOrderWithInventory();
        $order2 = $created2['order'];
        $token2 = $created2['public_token'];

        $expectedSign2 = md5("78801:25.00:sec1:USD:{$order2->order_number}");
        $response2 = $this->post("/en/orders/{$order2->order_number}/pay", ['token' => $token2]);
        $location2 = (string) $response2->headers->get('Location');
        $this->assertStringStartsWith('https://pay.fk.money/?', $location2);
        parse_str((string) parse_url($location2, PHP_URL_QUERY), $query2);
        $this->assertSame($expectedSign2, $query2['s'] ?? null);
        Http::assertSentCount(1);
    }
}
