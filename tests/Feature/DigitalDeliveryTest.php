<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DigitalInventory;
use App\Models\Product;
use App\Models\User;
use App\Services\Delivery\DigitalDeliveryService;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DigitalDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_delivery_falls_back_to_manual_review_when_stock_is_exhausted(): void
    {
        Mail::fake();

        $category = Category::create(['slug' => 'cards', 'name' => ['en' => 'Cards']]);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'AUTO-RACE-1',
            'slug' => 'auto-race-1',
            'name' => ['en' => 'Auto Card'],
            'description' => ['en' => 'Desc'],
            'region' => 'US',
            'price_usd' => '15.00',
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);

        $invService = app(DigitalInventoryService::class);
        $inv = $invService->addCode($product, 'RACE-CODE-1111-2222');

        $customer = Customer::create(['name' => 'Buyer', 'email' => 'race@example.test']);
        $orderService = app(OrderService::class);
        $order = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]])['order'];

        // Simulate another order consuming the last available code before payment finishes
        $inv->update(['status' => InventoryStatus::Revoked]);

        $orderService->transitionStatus($order, OrderStatus::PendingPayment);
        $paid = $orderService->transitionStatus($order, OrderStatus::Paid);

        $result = app(DigitalDeliveryService::class)->fulfillOrder($paid);
        $this->assertSame(OrderStatus::ManualReview, $result->status);
    }

    public function test_mode_b_manual_delivery_workflow_assigns_code_and_marks_delivered(): void
    {
        Mail::fake();

        $category = Category::create(['slug' => 'manual', 'name' => ['en' => 'Manual']]);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'MANUAL-ITEM-1',
            'slug' => 'manual-item-1',
            'name' => ['en' => 'Manual Voucher'],
            'description' => ['en' => 'Desc'],
            'region' => 'Global',
            'price_usd' => '30.00',
            'delivery_mode' => DeliveryMode::Manual,
            'manual_in_stock' => true,
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Operator',
            'email' => 'op@vaultkey.test',
            'password' => Hash::make('Pass123!'),
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        $customer = Customer::create(['name' => 'Manual Buyer', 'email' => 'mbuyer@example.test']);
        $orderService = app(OrderService::class);
        $order = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]])['order'];

        $orderService->transitionStatus($order, OrderStatus::PendingPayment);
        $paid = $orderService->transitionStatus($order, OrderStatus::Paid);

        $deliveryService = app(DigitalDeliveryService::class);
        $afterPaid = $deliveryService->fulfillOrder($paid);

        // Mode B pauses in ManualReview
        $this->assertSame(OrderStatus::ManualReview, $afterPaid->status);

        // Operator enters a code and confirms manual delivery
        $item = $afterPaid->items()->firstOrFail();
        $deliveredInv = $deliveryService->manualDeliverItem(
            item: $item,
            existingInventory: null,
            newPlainCode: 'MANUAL-DELIV-7777-8888',
            admin: $admin,
            comment: 'Verified and issued by operator',
        );

        $this->assertSame(InventoryStatus::Delivered, $deliveredInv->status);
        $this->assertSame($admin->id, $deliveredInv->delivered_by);
        $this->assertSame(OrderStatus::Delivered, $afterPaid->fresh()->status);
        $this->assertSame('MANUAL-DELIV-7777-8888', app(DigitalInventoryService::class)->revealCode($deliveredInv, $admin));
    }
}
