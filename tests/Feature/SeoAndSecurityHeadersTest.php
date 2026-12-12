<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndSecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_contains_all_six_locales_and_excludes_private_routes(): void
    {
        $this->seed();

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $body = $response->getContent();
        foreach (['en', 'ru', 'zh', 'tr', 'fa', 'ar'] as $locale) {
            $this->assertStringContainsString("/{$locale}/catalog", $body);
        }
        $this->assertStringContainsString('/en/product/demo-psn-gift-card-25-usd-us', $body);
        $this->assertStringNotContainsString('/admin', $body);
        $this->assertStringNotContainsString('/account', $body);
    }

    public function test_robots_txt_disallows_sensitive_paths_and_links_sitemap(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));

        $body = $response->getContent();
        $this->assertStringContainsString('Disallow: /admin/', $body);
        $this->assertStringContainsString('Disallow: /api/', $body);
        $this->assertStringContainsString('Sitemap:', $body);
    }

    public function test_security_headers_are_applied_to_responses(): void
    {
        $response = $this->get('/en');
        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_sync_pending_payments_command_cancels_expired_unpaid_orders(): void
    {
        $customer = Customer::create(['name' => 'Stale Buyer', 'email' => 'stale@example.test']);
        $order = Order::create([
            'order_number' => 'ORD-EXPIRED-1',
            'customer_id' => $customer->id,
            'customer_email' => $customer->email,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'subtotal_usd' => '10.00',
            'total_usd' => '10.00',
            'public_access_token_hash' => hash('sha256', 'stale'),
        ]);
        $order->forceFill(['created_at' => now()->subHours(4)])->save();

        $payment = Payment::create([
            'order_id' => $order->id,
            'provider' => 'fk_merchant',
            'idempotency_key' => 'stale-idem-1',
            'amount_usd' => '10.00',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->subHour(),
        ]);
        $payment->forceFill(['created_at' => now()->subDays(2)])->save();

        $this->artisan('payments:sync-pending')->assertExitCode(0);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }
}
