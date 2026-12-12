<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Services\Analytics\DashboardMetricsService;
use App\Services\Delivery\DigitalDeliveryService;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use App\Services\Refunds\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AnalyticsAndRefundsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_metrics_exclude_demo_data_and_compute_real_metrics_accurately(): void
    {
        Mail::fake();
        $this->seed(); // Seeds demo products + demo inventory (is_demo = true)

        /** @var DashboardMetricsService $metrics */
        $metrics = app(DashboardMetricsService::class);

        $initial = $metrics->summary();
        $this->assertSame(0.0, $initial['revenue_usd']);
        $this->assertSame(0, $initial['orders_total']);
        $this->assertSame(0, $initial['inventory_available']);

        // Create real product + real inventory
        $cat = Category::firstOrFail();
        $product = Product::create([
            'category_id' => $cat->id,
            'sku' => 'REAL-SKU-1',
            'slug' => 'real-sku-1',
            'name' => ['en' => 'Real Card $20'],
            'description' => ['en' => 'Real'],
            'region' => 'US',
            'price_usd' => '20.00',
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
            'is_demo' => false,
        ]);

        $invService = app(DigitalInventoryService::class);
        $invService->addCode($product, 'REAL-CODE-1001-AAAA', isDemo: false);
        $invService->addCode($product, 'REAL-CODE-1002-BBBB', isDemo: false);
        $invService->addCode($product, 'REAL-CODE-1003-CCCC', isDemo: false);

        $customer = Customer::create(['name' => 'Real Buyer', 'email' => 'real@example.test', 'is_demo' => false]);
        $orderService = app(OrderService::class);

        // 1. Paid & delivered real order ($20.00)
        $paidOrder = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]])['order'];
        Payment::create([
            'order_id' => $paidOrder->id,
            'provider' => 'fk_merchant',
            'provider_transaction_id' => 'REAL-TX-1',
            'idempotency_key' => 'idem-1',
            'amount_usd' => '20.00',
            'fee_usd' => '0.80',
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'is_demo' => false,
        ]);
        $orderService->transitionStatus($paidOrder, OrderStatus::PendingPayment);
        $paidOrder = $orderService->transitionStatus($paidOrder, OrderStatus::Paid);
        app(DigitalDeliveryService::class)->fulfillOrder($paidOrder);

        // 2. Unpaid real order ($20.00)
        $unpaidOrder = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]])['order'];
        $orderService->transitionStatus($unpaidOrder, OrderStatus::PendingPayment);

        $summary = $metrics->summary();
        $this->assertSame(20.0, $summary['revenue_usd']);
        $this->assertSame(2, $summary['orders_total']);
        $this->assertSame(1, $summary['orders_paid']);
        $this->assertSame(1, $summary['orders_unpaid']);
        $this->assertSame(20.0, $summary['average_check_usd']);
        $this->assertSame(2, $summary['inventory_available']);

        $paymentStats = $metrics->paymentStats();
        $this->assertSame(1, $paymentStats['paid_count']);
        $this->assertSame(20.0, $paymentStats['paid_amount_usd']);
        $this->assertSame(0.8, $paymentStats['total_fees_usd']);

        $chart = $metrics->salesByPeriod(7);
        $this->assertCount(7, $chart['labels']);
        $this->assertSame(20.0, end($chart['revenue']));
    }

    public function test_refund_service_approve_complete_and_reject_workflows(): void
    {
        Mail::fake();

        $accountant = User::create([
            'name' => 'Accountant',
            'email' => 'acc@vaultkey.test',
            'password' => Hash::make('Secret123!'),
            'role' => UserRole::Accountant,
            'is_active' => true,
        ]);

        $cat = Category::create(['slug' => 'cat-r', 'name' => ['en' => 'Cat']]);
        $product = Product::create([
            'category_id' => $cat->id,
            'sku' => 'REF-SKU-1',
            'slug' => 'ref-sku-1',
            'name' => ['en' => 'Card'],
            'description' => ['en' => 'Desc'],
            'region' => 'US',
            'price_usd' => '25.00',
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);
        app(DigitalInventoryService::class)->addCode($product, 'REF-CODE-1111-2222');

        $customer = Customer::create(['name' => 'Ref Buyer', 'email' => 'ref@example.test']);
        $orderService = app(OrderService::class);
        $order = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]])['order'];
        $payment = Payment::create([
            'order_id' => $order->id,
            'provider' => 'fk_merchant',
            'idempotency_key' => 'ref-idem-1',
            'amount_usd' => '25.00',
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        $orderService->transitionStatus($order, OrderStatus::PendingPayment);
        $paid = $orderService->transitionStatus($order, OrderStatus::Paid);
        $delivered = app(DigitalDeliveryService::class)->fulfillOrder($paid);

        $refund = Refund::create([
            'order_id' => $delivered->id,
            'payment_id' => $payment->id,
            'customer_id' => $customer->id,
            'amount_usd' => '25.00',
            'reason' => 'Unredeemed voucher claim',
            'status' => RefundStatus::Requested,
            'history' => [],
        ]);

        /** @var RefundService $refundService */
        $refundService = app(RefundService::class);
        $approved = $refundService->approve($refund, $accountant, 'Approved after check');
        $this->assertSame(RefundStatus::Approved, $approved->status);

        $completed = $refundService->complete($approved, $accountant, 'FK-REF-99', 'Paid back', revokeCodes: true);
        $this->assertSame(RefundStatus::Completed, $completed->status);
        $this->assertSame(OrderStatus::Refunded, $delivered->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(InventoryStatus::Revoked, $product->digitalInventory()->firstOrFail()->status);
        $this->assertSame(0, $customer->fresh()->orders_count);
    }
}
