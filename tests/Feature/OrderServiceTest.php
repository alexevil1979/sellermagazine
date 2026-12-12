<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OutOfStockException;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createProductWithStock(int $stockCount, bool $isDemo = false): Product
    {
        $category = Category::create([
            'slug' => 'digital-games',
            'name' => ['en' => 'Digital Game Codes'],
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'GAME-' . uniqid(),
            'slug' => 'game-' . uniqid(),
            'name' => ['en' => 'Test Game Key'],
            'description' => ['en' => 'Test description'],
            'region' => 'Global',
            'price_usd' => '19.50',
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
            'is_demo' => $isDemo,
        ]);

        /** @var DigitalInventoryService $inventory */
        $inventory = app(DigitalInventoryService::class);
        for ($i = 1; $i <= $stockCount; $i++) {
            $inventory->addCode($product, "TEST-KEY-{$product->id}-{$i}", isDemo: $isDemo);
        }

        return $product;
    }

    public function test_rejects_order_when_real_inventory_is_insufficient(): void
    {
        $product = $this->createProductWithStock(1);
        $customer = Customer::create([
            'name' => 'Alex Buyer',
            'email' => 'alex@example.test',
        ]);

        /** @var OrderService $orderService */
        $orderService = app(OrderService::class);

        $this->expectException(OutOfStockException::class);
        $orderService->createOrder($customer, [
            ['product_id' => $product->id, 'quantity' => 2],
        ]);
    }

    public function test_creates_order_with_token_lookup_and_updates_status_history_and_customer_stats(): void
    {
        $product = $this->createProductWithStock(3);
        $customer = Customer::create([
            'name' => 'Maria Buyer',
            'email' => 'maria@example.test',
            'telegram' => '@maria_test',
        ]);

        /** @var OrderService $orderService */
        $orderService = app(OrderService::class);

        $created = $orderService->createOrder(
            customer: $customer,
            items: [['product_id' => $product->id, 'quantity' => 2]],
            locale: 'ru',
            clientIp: '127.0.0.1',
        );

        $order = $created['order'];
        $token = $created['public_token'];

        $this->assertStringStartsWith('ORD-', $order->order_number);
        $this->assertSame('39.00', (string) $order->total_usd);
        $this->assertSame(OrderStatus::New, $order->status);
        $this->assertCount(1, $order->statusHistories);

        // Secure lookup succeeds only with matching token
        $this->assertNotNull($orderService->findByNumberAndToken($order->order_number, $token));
        $this->assertNull($orderService->findByNumberAndToken($order->order_number, 'wrong-token'));

        // Transition through payment and delivery
        $orderService->transitionStatus($order, OrderStatus::PendingPayment, 'Checkout initiated');
        $paidOrder = $orderService->transitionStatus($order, OrderStatus::Paid, 'Verified via webhook');

        $this->assertSame(OrderStatus::Paid, $paidOrder->status);
        $this->assertSame(PaymentStatus::Paid, $paidOrder->payment_status);
        $this->assertNotNull($paidOrder->paid_at);

        $customer->refresh();
        $this->assertSame(1, $customer->orders_count);
        $this->assertSame('39.00', (string) $customer->total_spent_usd);
    }
}
