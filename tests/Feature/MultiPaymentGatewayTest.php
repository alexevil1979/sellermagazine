<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Exceptions\PaymentGatewayException;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\TelegramUser;
use App\Models\User;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\Support\BetaTransferDirections;
use App\Services\Security\TwoFactorService;
use App\Services\Settings\SettingsService;
use App\Services\Telegram\TelegramInitDataValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MultiPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderWithStock(float $priceUsd = 20.00): array
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'gift-cards-test'],
            ['name' => ['en' => 'Gift Cards'], 'is_active' => true]
        );

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'TEST-GC-' . random_int(1000, 9999),
            'slug' => 'test-gc-' . random_int(1000, 9999),
            'name' => ['en' => 'Test Gift Card'],
            'description' => ['en' => 'Digital code'],
            'region' => 'US',
            'price_usd' => $priceUsd,
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);

        app(DigitalInventoryService::class)->importCodes($product, ['CODE-TEST-' . random_int(10000, 99999)]);

        $customer = Customer::create([
            'name' => 'Buyer One',
            'email' => 'buyer' . random_int(100, 99999) . '@example.com',
        ]);

        $created = app(OrderService::class)->createOrder(
            customer: $customer,
            items: [['product_id' => $product->id, 'quantity' => 1]],
            locale: 'en',
        );

        return ['order' => $created['order'], 'token' => $created['public_token'], 'customer' => $customer];
    }

    private function createStaff(UserRole $role): User
    {
        return User::create([
            'name' => $role->value,
            'email' => $role->value . '@vaultkey.test',
            'password' => Hash::make('Secret123!'),
            'role' => $role,
            'is_active' => true,
            'two_factor_secret' => app(TwoFactorService::class)->generateSecret(),
            'two_factor_recovery_codes' => ['AAAAA-BBBBB'],
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_migration_seeds_gateways_and_rbac_protects_admin_resource(): void
    {
        $this->assertGreaterThanOrEqual(16, PaymentGateway::query()->count());
        $this->assertTrue(PaymentGateway::query()->where('code', 'fk_merchant')->firstOrFail()->enabled);
        $this->assertFalse(PaymentGateway::query()->where('code', 'nowpayments')->firstOrFail()->enabled);
        $this->assertFalse(PaymentGateway::query()->where('code', 'cashera')->firstOrFail()->enabled);

        $superAdmin = $this->createStaff(UserRole::SuperAdmin);
        $admin = $this->createStaff(UserRole::Administrator);
        $support = $this->createStaff(UserRole::Support);
        $accountant = $this->createStaff(UserRole::Accountant);

        $this->actingAs($superAdmin)->withSession(['admin_2fa_verified' => true])
            ->get('/admin/payment-gateways')->assertOk();

        $this->assertTrue($admin->hasPermission('payment_gateways.view'));
        $this->assertTrue($admin->can('viewAny', PaymentGateway::class));
        $this->assertFalse($support->can('viewAny', PaymentGateway::class));
        $this->assertFalse($accountant->can('viewAny', PaymentGateway::class));
    }

    public function test_available_offers_respect_enabled_min_amount_and_betatransfer_directions(): void
    {
        app(SettingsService::class)->set('catalog.fkwallet_usd_rate', '100', 'catalog');
        PaymentGateway::query()->update(['enabled' => false]);

        PaymentGateway::query()->where('code', 'nowpayments')->firstOrFail()->update([
            'enabled' => true,
            'min_amount_usd' => 5.00,
            'sort_order' => 10,
        ]);
        PaymentGateway::query()->where('code', 'stripe')->firstOrFail()->update([
            'enabled' => true,
            'min_amount_usd' => 25.00,
            'sort_order' => 20,
        ]);
        PaymentGateway::query()->where('code', 'betatransfer')->firstOrFail()->update([
            'enabled' => true,
            'min_amount_usd' => 0,
            'sort_order' => 30,
            'config' => [
                'payment_directions' => BetaTransferDirections::defaultRows(),
            ],
        ]);

        $manager = app(PaymentGatewayManager::class);

        $smallOffers = collect($manager->availableOffers(3.00))->pluck('code')->all();
        $this->assertSame([], $smallOffers);

        $tenOffers = collect($manager->availableOffers(10.00))->pluck('code')->all();
        $this->assertContains('nowpayments', $tenOffers);
        $this->assertNotContains('stripe', $tenOffers);
        $this->assertContains('betatransfer__Card4', $tenOffers); // 1000 RUB == $10 at rate 100
        $this->assertContains('betatransfer__Crypto', $tenOffers); // $5 min

        $thirtyOffers = collect($manager->availableOffers(30.00))->pluck('code')->all();
        $this->assertContains('stripe', $thirtyOffers);
    }

    public function test_create_payment_and_verified_webhook_for_nowpayments_cashera_platega_freekassa_stripe(): void
    {
        app(SettingsService::class)->set('catalog.fkwallet_usd_rate', '90', 'catalog');
        config(['fkwallet.verify_ip' => false]);

        // 1) NOWPayments
        PaymentGateway::query()->where('code', 'nowpayments')->firstOrFail()->update([
            'enabled' => true,
            'extra_commission_percent' => 5.0,
            'config' => ['api_key' => 'np_key', 'ipn_secret' => 'np_secret', 'pay_currency' => 'usdttrc20'],
        ]);
        Http::fake([
            'https://api.nowpayments.io/v1/invoice' => Http::response(['id' => 'np_inv_1', 'invoice_url' => 'https://nowpayments.io/payment/?iid=np_inv_1']),
            'https://api.cashera.cash/api/v1/integration/transactions' => Http::response(['uuid' => 'cash_uuid_1', 'payment_url' => 'https://pay.cashera.cash/tx/1']),
            'https://api.cashera.cash/api/v1/integration/transactions/cash_uuid_1' => Http::response(['uuid' => 'cash_uuid_1', 'status' => 'paid']),
            'https://app.platega.io/v2/transaction/process' => Http::response(['transactionId' => 'pl_tx_1', 'url' => 'https://pay.platega.io/1']),
            'https://api.fk.life/v1/orders/create' => Http::response(['orderId' => 'fk_sbp_1', 'location' => 'https://pay.fk.money/sbp/1']),
            'https://api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1']),
        ]);

        $manager = app(PaymentGatewayManager::class);

        // Disabled gateway rejected
        $disabledCtx = $this->createOrderWithStock(10.00);
        try {
            $manager->createPayment($disabledCtx['order'], 'pally');
            $this->fail('Disabled gateway should throw PaymentGatewayException');
        } catch (PaymentGatewayException) {
            $this->assertTrue(true);
        }

        // NOWPayments init (with +5% commission => $10.50) + webhook invalid/valid/duplicate
        $npCtx = $this->createOrderWithStock(10.00);
        $npInit = $manager->createPayment($npCtx['order'], 'nowpayments');
        $this->assertSame('https://nowpayments.io/payment/?iid=np_inv_1', $npInit->paymentUrl);
        $this->assertSame('10.50', (string) $npInit->payment->amount_usd);

        $npBodyArr = ['order_id' => $npCtx['order']->order_number, 'payment_id' => 'np_pay_1', 'payment_status' => 'finished', 'price_amount' => 10.5];
        ksort($npBodyArr);
        $npRaw = json_encode($npBodyArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $npSig = hash_hmac('sha512', $npRaw, 'np_secret');

        $this->call('POST', '/api/v1/webhooks/payments/nowpayments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_NOWPAYMENTS_SIG' => 'bad_sig',
        ], $npRaw)->assertStatus(400);
        $this->assertSame(OrderStatus::PendingPayment, $npCtx['order']->fresh()->status);

        $this->call('POST', '/api/v1/webhooks/payments/nowpayments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_NOWPAYMENTS_SIG' => $npSig,
        ], $npRaw)->assertOk();
        $this->assertSame(PaymentStatus::Paid, $npCtx['order']->fresh()->payment_status);
        $this->assertSame(OrderStatus::Delivered, $npCtx['order']->fresh()->status);

        // Duplicate webhook stays idempotent
        $this->call('POST', '/api/v1/webhooks/payments/nowpayments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_NOWPAYMENTS_SIG' => $npSig,
        ], $npRaw)->assertOk();

        // 2) Cashera (amount sent in kopecks: $10 * 90 * 100 = 90000)
        PaymentGateway::query()->where('code', 'cashera')->firstOrFail()->update([
            'enabled' => true,
            'config' => ['api_key' => 'cash_key', 'api_secret' => 'cash_secret', 'payment_method' => 'sbp'],
        ]);
        $cashCtx = $this->createOrderWithStock(10.00);
        $cashInit = $manager->createPayment($cashCtx['order'], 'cashera');
        $this->assertSame('https://pay.cashera.cash/tx/1', $cashInit->paymentUrl);
        Http::assertSent(fn ($req) => str_contains($req->url(), 'api.cashera.cash/api/v1/integration/transactions') && ($req['amount'] ?? null) === 90000);

        $this->postJson('/api/v1/webhooks/payments/cashera', [
            'event' => 'transaction.status_updated',
            'transaction' => ['uuid' => 'cash_uuid_1', 'status' => 'paid', 'external_id' => $cashCtx['order']->order_number],
        ], ['X-Api-Key' => 'cash_key', 'X-Secret' => 'cash_secret'])->assertOk();
        $this->assertSame(OrderStatus::Delivered, $cashCtx['order']->fresh()->status);

        // 3) Platega
        PaymentGateway::query()->where('code', 'platega')->firstOrFail()->update([
            'enabled' => true,
            'config' => ['merchant_id' => 'pm_1', 'secret' => 'ps_1', 'webhook_token_key' => 'token', 'webhook_token_value' => 'tok_ok'],
        ]);
        $plCtx = $this->createOrderWithStock(10.00);
        $plInit = $manager->createPayment($plCtx['order'], 'platega');
        $this->assertSame('https://pay.platega.io/1', $plInit->paymentUrl);

        // 4) FreeKassa SBP (i=44) + MD5 webhook ack 'YES'
        PaymentGateway::query()->where('code', 'freekassa_sbp')->firstOrFail()->update([
            'enabled' => true,
            'config' => ['shop_id' => '777', 'api_key' => 'fk_api', 'secret_word_2' => 'fk_sw2', 'verify_webhook_ip' => false],
        ]);
        $fkCtx = $this->createOrderWithStock(10.00);
        $fkInit = $manager->createPayment($fkCtx['order'], 'freekassa_sbp');
        $this->assertSame('https://pay.fk.money/sbp/1', $fkInit->paymentUrl);
        Http::assertSent(fn ($req) => str_contains($req->url(), 'api.fk.life/v1/orders/create') && ($req['i'] ?? null) === 44);

        $fkSign = md5("777:900:fk_sw2:{$fkCtx['order']->order_number}");
        $this->post('/api/v1/webhooks/payments/freekassa', [
            'MERCHANT_ID' => '777',
            'AMOUNT' => '900',
            'intid' => 'fk_int_1',
            'MERCHANT_ORDER_ID' => $fkCtx['order']->order_number,
            'SIGN' => $fkSign,
        ])->assertOk()->assertSeeText('YES');
        $this->assertSame(OrderStatus::Delivered, $fkCtx['order']->fresh()->status);

        // 5) Stripe + Stripe-Signature webhook
        PaymentGateway::query()->where('code', 'stripe')->firstOrFail()->update([
            'enabled' => true,
            'config' => ['secret_key' => 'sk_test_123', 'webhook_secret' => 'whsec_123'],
        ]);
        $stCtx = $this->createOrderWithStock(15.00);
        $stInit = $manager->createPayment($stCtx['order'], 'stripe');
        $this->assertSame('https://checkout.stripe.com/c/pay/cs_test_1', $stInit->paymentUrl);

        $stRaw = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_1',
                    'payment_intent' => 'pi_test_1',
                    'payment_status' => 'paid',
                    'amount_total' => 1500,
                    'client_reference_id' => $stCtx['order']->order_number,
                ],
            ],
        ]);
        $ts = time();
        $stSig = "t={$ts},v1=" . hash_hmac('sha256', "{$ts}.{$stRaw}", 'whsec_123');
        $this->call('POST', '/api/v1/webhooks/payments/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $stSig,
        ], $stRaw)->assertOk();
        $this->assertSame(OrderStatus::Delivered, $stCtx['order']->fresh()->status);
    }

    public function test_storefront_and_miniapp_support_multiple_gateways(): void
    {
        PaymentGateway::query()->where('code', 'nowpayments')->firstOrFail()->update([
            'enabled' => true,
            'name' => 'NOWPayments Crypto',
            'config' => ['api_key' => 'np_key', 'ipn_secret' => 'np_secret'],
        ]);
        Http::fake([
            'https://api.nowpayments.io/v1/invoice' => Http::response(['id' => 'np_web_1', 'invoice_url' => 'https://nowpayments.io/payment/?iid=np_web_1']),
        ]);

        $ctx = $this->createOrderWithStock(12.00);
        $order = $ctx['order'];
        $token = $ctx['token'];

        // Web order-show renders both gateways
        $this->get("/en/orders/{$order->order_number}?token={$token}")
            ->assertOk()
            ->assertSee('FKWallet / FreeKassa')
            ->assertSee('NOWPayments Crypto');

        // Web pay redirects to chosen gateway
        $this->post("/en/orders/{$order->order_number}/pay", [
            'token' => $token,
            'gateway' => 'nowpayments',
        ])->assertRedirect('https://nowpayments.io/payment/?iid=np_web_1');

        // Telegram Mini App payOrder uses chosen gateway
        config(['telegram.enabled' => true, 'telegram.bot_token' => '999:TEST_TOKEN']);
        $tgUser = TelegramUser::create([
            'telegram_id' => 999888777,
            'first_name' => 'TG Buyer',
            'preferred_locale' => 'en',
        ]);
        $order->update(['telegram_user_id' => $tgUser->telegram_id]);
        $initData = TelegramInitDataValidator::signForTesting(['id' => 999888777, 'first_name' => 'TG Buyer'], '999:TEST_TOKEN');

        $this->withHeaders(['X-Telegram-Init-Data' => $initData])
            ->postJson("/api/v1/tg/orders/{$order->order_number}/pay", ['gateway' => 'nowpayments'])
            ->assertOk()
            ->assertJsonPath('provider', 'nowpayments')
            ->assertJsonPath('payment_url', 'https://nowpayments.io/payment/?iid=np_web_1');
    }
}
