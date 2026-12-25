<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Refund;
use App\Models\SupportTicket;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutAndCustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    private function createProductWithCode(string $plainCode): Product
    {
        $category = Category::create([
            'slug' => 'test-cards',
            'name' => ['en' => 'Test Cards'],
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'TEST-SKU-' . uniqid(),
            'slug' => 'test-slug-' . uniqid(),
            'name' => ['en' => 'Test Card $10'],
            'description' => ['en' => 'Test description'],
            'activation_instructions' => ['en' => 'Redeem in store'],
            'region' => 'US',
            'price_usd' => '10.00',
            'cost_usd' => '8.00',
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);

        app(DigitalInventoryService::class)->addCode($product, $plainCode);

        return $product;
    }

    public function test_customer_can_register_login_and_access_account_cabinet(): void
    {
        $register = $this->post('/en/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.test',
            'telegram' => '@jane_doe',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $register->assertRedirect('/en/account');
        $this->assertAuthenticated('customer');

        $this->get('/en/account')->assertStatus(200)->assertSee('Jane Doe');

        $this->post('/en/logout')->assertRedirect('/en');
        $this->assertGuest('customer');

        $login = $this->post('/en/login', [
            'email' => 'jane@example.test',
            'password' => 'StrongPass123!',
        ]);
        $login->assertRedirect('/en/account');
        $this->assertAuthenticated('customer');
    }

    public function test_checkout_creates_order_and_rejects_excess_quantity(): void
    {
        $product = $this->createProductWithCode('SECRET-CODE-1111-2222');

        // Exceeds real stock (1 available)
        $failed = $this->post('/en/checkout', [
            'product_id' => $product->id,
            'quantity' => 2,
            'name' => 'Buyer One',
            'email' => 'buyer1@example.test',
            'accept_terms' => '1',
        ]);
        $failed->assertSessionHasErrors('quantity');
        $this->assertSame(0, Order::count());

        // Valid quantity
        $success = $this->post('/en/checkout', [
            'product_id' => $product->id,
            'quantity' => 1,
            'name' => 'Buyer One',
            'email' => 'buyer1@example.test',
            'telegram' => '@buyer1',
            'accept_terms' => '1',
        ]);

        $order = Order::firstOrFail();
        $success->assertRedirectContains("/en/orders/{$order->order_number}?token=");

        // Unauthorized view without token or customer session is blocked
        $this->get("/en/orders/{$order->order_number}")->assertStatus(403);
    }

    public function test_delivered_codes_visible_only_when_authorized_and_never_in_public_api(): void
    {
        $plainCode = 'ULTRA-SECRET-9999-8888';
        $product = $this->createProductWithCode($plainCode);
        $customer = Customer::create([
            'name' => 'Auth Buyer',
            'email' => 'authbuyer@example.test',
            'password' => bcrypt('Pass1234!'),
        ]);

        /** @var OrderService $orderService */
        $orderService = app(OrderService::class);
        $created = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]]);
        $order = $created['order'];
        $token = $created['public_token'];

        $orderService->transitionStatus($order, OrderStatus::PendingPayment);
        $orderService->transitionStatus($order, OrderStatus::Paid);
        $orderService->transitionStatus($order, OrderStatus::Processing);

        // Assign inventory item to order_item and mark delivered
        $item = $order->items()->firstOrFail();
        $inv = $product->availableInventory()->firstOrFail();
        $inv->update([
            'status' => InventoryStatus::Delivered,
            'order_item_id' => $item->id,
            'delivered_at' => now(),
        ]);
        $item->update(['delivered_quantity' => 1]);
        $orderService->transitionStatus($order, OrderStatus::Delivered);

        // Email-only lookup MUST NOT reveal digital code
        $emailLookup = $this->post('/en/order-lookup', [
            'order_number' => $order->order_number,
            'email' => 'authbuyer@example.test',
        ]);
        $emailLookup->assertStatus(200);
        $emailLookup->assertDontSee($plainCode);

        // Public API MUST NOT reveal digital code or supplier cost
        $apiCatalog = $this->getJson('/api/v1/catalog');
        $apiCatalog->assertStatus(200);
        $this->assertStringNotContainsString($plainCode, $apiCatalog->getContent());
        $this->assertStringNotContainsString('cost_usd', $apiCatalog->getContent());

        $apiOrder = $this->getJson("/api/v1/orders/{$order->order_number}/status?token={$token}");
        $apiOrder->assertStatus(200);
        $apiOrder->assertJsonFragment(['status' => 'delivered']);
        $this->assertStringNotContainsString($plainCode, $apiOrder->getContent());

        // Authorized token view DOES display decrypted code & logs reveal
        $tokenView = $this->get("/en/orders/{$order->order_number}?token={$token}");
        $tokenView->assertStatus(200);
        $tokenView->assertSee($plainCode);

        $this->assertTrue(
            AuditLog::query()->where('action', 'digital_inventory.revealed')->exists()
        );

        // Customer can request refund from account cabinet
        $this->actingAs($customer, 'customer')
            ->post("/en/account/orders/{$order->order_number}/refund", [
                'reason' => 'Code could not be redeemed on account.',
            ])
            ->assertRedirect();

        $this->assertSame(RefundStatus::Requested, Refund::firstOrFail()->status);
        $this->assertSame(OrderStatus::RefundPending, $order->fresh()->status);
    }

    public function test_support_ticket_submission_creates_ticket_and_initial_message(): void
    {
        $token = app(\App\Services\Support\SupportAntiSpamService::class)->issueFormToken(now()->subSeconds(5));

        $response = $this->post('/en/contacts', [
            '_vk_ts' => $token,
            'email' => 'help@example.test',
            'telegram' => '@helpuser',
            'subject' => 'Region verification question',
            'message' => 'Please confirm whether US card works on US account.',
        ]);

        $response->assertRedirect();
        $ticket = SupportTicket::firstOrFail();
        $this->assertStringStartsWith('TKT-', $ticket->ticket_number);
        $this->assertSame('web', $ticket->source);
        $this->assertCount(1, $ticket->messages);
    }
}
