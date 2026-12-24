<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DigitalInventory;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Catalog\FKWalletCatalogSyncService;
use App\Services\Delivery\DigitalDeliveryService;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FKWalletCatalogSyncTest extends TestCase
{
    use RefreshDatabase;

    private function fakeFkWalletKeys(): void
    {
        config()->set('fkwallet.fkwallet.base_url', 'https://api.fkwallet.io/v1');
        config()->set('fkwallet.fkwallet.public_key', 'pub-test-key');
        config()->set('fkwallet.fkwallet.private_key', 'priv-test-secret');
        config()->set('fkwallet.fkwallet.currency_id', 2);
    }

    public function test_fkwallet_catalog_sync_imports_categories_converts_currency_excludes_roots_and_deactivates_stale(): void
    {
        $this->seed();
        $this->fakeFkWalletKeys();

        $categoriesPayload = [
            'status' => 'ok',
            'data' => [
                [
                    'id' => 1,
                    'name_ru' => 'Telegram Звезды',
                    'name_en' => 'Telegram Stars',
                    'description_ru' => 'Пополнение звезд',
                    'description_en' => 'Telegram Stars top-up',
                    'slug' => 'telegram-stars',
                    'sort' => 1,
                    'parent_id' => null,
                    'logo' => 'https://cdn.fkwallet.io/images/tg-stars.png',
                ],
                [
                    'id' => 2,
                    'name_ru' => 'Telegram Premium',
                    'name_en' => 'Telegram Premium',
                    'description_ru' => 'Подписка Telegram Premium',
                    'description_en' => 'Telegram Premium subscription',
                    'slug' => 'telegram-premium',
                    'sort' => 2,
                    'parent_id' => null,
                    'logo' => 'https://cdn.fkwallet.io/images/tg-premium.png',
                ],
                [
                    'id' => 11,
                    'name_ru' => 'Apple Wallet Code',
                    'name_en' => 'Apple Wallet Code',
                    'slug' => 'apple-wallet-code',
                    'sort' => 2,
                    'parent_id' => null,
                    'logo' => 'https://cdn.fkwallet.io/images/apple.png',
                ],
                [
                    'id' => 111,
                    'name_ru' => 'Apple Wallet Code | TR',
                    'name_en' => 'Apple Wallet Code | TR',
                    'slug' => 'apple-tr',
                    'sort' => 1,
                    'parent_id' => 11,
                    'logo' => 'https://cdn.fkwallet.io/images/apple-tr.png',
                ],
                [
                    'id' => 826,
                    'name_ru' => 'Мобильные операторы',
                    'name_en' => 'Mobile operators',
                    'slug' => 'mobile-ops',
                    'sort' => 99,
                    'parent_id' => null,
                    'logo' => null,
                ],
            ],
        ];

        $currenciesPayload = [
            'status' => 'ok',
            'data' => [
                ['id' => 1, 'code' => 'RUB', 'course' => 1],
                ['id' => 2, 'code' => 'USD', 'course' => 80.0],
            ],
        ];

        $appleProducts = [
            [
                'id' => 2001,
                'name_ru' => 'Apple Wallet Code 100 TL | TR',
                'name_en' => 'Apple Wallet Code 100 TL | TR',
                'description_ru' => '<p>Официальный ваучер Apple Turkey</p>',
                'description_en' => '<p>Official Apple Turkey Gift Card</p>',
                'help_description_en' => '<p>Redeem in App Store TR</p>',
                'logo' => 'https://cdn.fkwallet.io/images/apple-100tl.png',
                'price' => 160,
                'price_type' => 'FIXED',
                'currency' => 'RUB',
                'fields' => [],
            ],
        ];

        $includeApple = true;

        Http::fake(function ($request) use ($currenciesPayload, $categoriesPayload, &$appleProducts, &$includeApple) {
            $url = $request->url();

            if (str_contains($url, '/currencies')) {
                return Http::response($currenciesPayload, 200);
            }
            if (str_contains($url, '/op/categories/2/products')) {
                return Http::response([
                    'status' => 'ok',
                    'data' => [
                        [
                            'id' => 1001,
                            'name_ru' => 'Telegram Premium 3 Месяца',
                            'name_en' => 'Telegram Premium 3 Months',
                            'description_en' => '3 Months instant',
                            'logo' => 'https://cdn.fkwallet.io/images/premium-3m.png',
                            'price' => 80,
                            'price_type' => 'FIXED',
                            'currency' => 'RUB',
                            'fields' => [
                                [
                                    'key' => 'Input1',
                                    'label' => 'Telegram Username',
                                    'placeholder' => '@username',
                                    'info' => ['ru' => 'Введите логин', 'en' => 'Enter your Telegram handle'],
                                    'regex' => '^@[a-zA-Z0-9_]{3,}$',
                                    'type' => 'TEXT',
                                    'required' => true,
                                ],
                            ],
                        ],
                        [
                            'id' => 1002,
                            'name_ru' => 'Переменная сумма',
                            'name_en' => 'Variable Topup',
                            'price' => 0,
                            'price_type' => 'CUSTOM',
                            'currency' => 'RUB',
                            'fields' => [],
                        ],
                    ],
                ], 200);
            }
            if (str_contains($url, '/op/categories/111/products')) {
                return Http::response([
                    'status' => 'ok',
                    'data' => $includeApple ? $appleProducts : [],
                ], 200);
            }
            if (str_contains($url, '/op/categories')) {
                return Http::response($categoriesPayload, 200);
            }

            return Http::response(['status' => 'error'], 404);
        });

        /** @var FKWalletCatalogSyncService $syncService */
        $syncService = app(FKWalletCatalogSyncService::class);
        $summary = $syncService->sync();

        $this->assertSame(80.0, $summary['usd_course']);
        $this->assertSame(2, $summary['categories_synced']);
        $this->assertSame(2, $summary['products_created']);
        $this->assertSame(1, $summary['products_skipped']);
        $this->assertNull(Category::where('external_provider', 'fkwallet')->where('external_id', '1')->first());
        $this->assertNull(Category::where('external_provider', 'fkwallet')->where('external_id', '826')->first());

        $tgPremium = Product::where('external_provider', 'fkwallet')->where('external_id', '1001')->firstOrFail();
        $this->assertSame('1.00', (string) $tgPremium->cost_usd);
        $this->assertSame('1.10', (string) $tgPremium->price_usd); // 10% default markup
        $this->assertSame(DeliveryMode::FkWalletApi, $tgPremium->delivery_mode);
        $this->assertFalse($tgPremium->is_demo);
        $this->assertSame('Global', $tgPremium->region);
        $this->assertSame('Input1', $tgPremium->required_fields[0]['key'] ?? null);
        $this->assertSame('Enter your Telegram handle', $tgPremium->required_fields[0]['info'] ?? null);

        $apple = Product::where('external_provider', 'fkwallet')->where('external_id', '2001')->firstOrFail();
        $this->assertSame('2.00', (string) $apple->cost_usd);
        $this->assertSame('2.20', (string) $apple->price_usd);
        $this->assertSame('TR', $apple->region);
        $this->assertSame('Official Apple Turkey Gift Card', $apple->t('description', 'en'));

        // Second sync removes Apple product 2001 -> should deactivate it and its category
        $includeApple = false;
        $summary2 = $syncService->sync();

        $this->assertSame(1, $summary2['products_deactivated']);
        $this->assertFalse($apple->fresh()->is_active);
        $this->assertTrue($tgPremium->fresh()->is_active);
    }

    public function test_checkout_validates_dynamic_required_fields_and_saves_customer_fields(): void
    {
        $this->seed();
        $category = Category::firstOrFail();

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'FKW-9901',
            'slug' => 'telegram-stars-50-9901',
            'name' => ['en' => 'Telegram 50 Stars'],
            'description' => ['en' => '50 Stars'],
            'region' => 'Global',
            'price_usd' => '1.10',
            'delivery_mode' => DeliveryMode::FkWalletApi,
            'required_fields' => [
                [
                    'key' => 'Input1',
                    'label' => 'Telegram Username',
                    'placeholder' => '@username',
                    'regex' => '^@[a-zA-Z0-9_]{3,}$',
                    'type' => 'TEXT',
                    'required' => true,
                ],
            ],
            'is_active' => true,
            'is_demo' => false,
        ]);

        // Missing or invalid format should fail validation
        $badResponse = $this->post('/en/checkout', [
            'product_id' => $product->id,
            'quantity' => 1,
            'name' => 'Test Buyer',
            'email' => 'buyer-tg@example.com',
            'customer_fields' => ['Input1' => 'bad_username'],
            'accept_terms' => '1',
        ]);
        $badResponse->assertSessionHasErrors(['customer_fields.Input1']);

        // Valid handle succeeds and persists customer_fields
        $goodResponse = $this->post('/en/checkout', [
            'product_id' => $product->id,
            'quantity' => 1,
            'name' => 'Test Buyer',
            'email' => 'buyer-tg@example.com',
            'customer_fields' => ['Input1' => '@alice_tg'],
            'accept_terms' => '1',
        ]);
        $goodResponse->assertRedirect();

        $orderItem = OrderItem::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(['Input1' => '@alice_tg'], $orderItem->customer_fields);
    }

    public function test_fkwallet_api_fulfillment_delivers_voucher_code_and_falls_back_to_manual_on_api_error(): void
    {
        $this->seed();
        $this->fakeFkWalletKeys();

        $category = Category::firstOrFail();
        $product = Product::create([
            'category_id' => $category->id,
            'external_provider' => 'fkwallet',
            'external_id' => '2001',
            'sku' => 'FKW-2001',
            'slug' => 'apple-tr-100-2001',
            'name' => ['en' => 'Apple TR 100 TL'],
            'description' => ['en' => 'Apple TR voucher'],
            'region' => 'TR',
            'price_usd' => '2.20',
            'cost_usd' => '2.00',
            'external_price_currency' => 'RUB',
            'external_price_raw' => '160.00',
            'delivery_mode' => DeliveryMode::FkWalletApi,
            'is_active' => true,
            'is_demo' => false,
        ]);

        $customer = Customer::create([
            'name' => 'API Customer',
            'email' => 'api-buyer@example.com',
            'status' => CustomerStatus::Active,
        ]);

        /** @var OrderService $orderService */
        $orderService = app(OrderService::class);
        /** @var DigitalDeliveryService $deliveryService */
        $deliveryService = app(DigitalDeliveryService::class);

        Http::fake([
            '*/op/create' => Http::sequence()
                ->push([
                    'status' => 'ok',
                    'data' => [
                        'order_id' => 'FKW-ORD-777',
                        'status' => 'completed',
                        'code' => 'APPL-VOUCHER-7788-9900',
                    ],
                ], 200)
                ->push([
                    'status' => 'error',
                    'message' => 'Product temporarily unavailable',
                ], 422),
        ]);

        // Success case
        $created = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]]);
        $order = $orderService->transitionStatus($created['order'], OrderStatus::PendingPayment);
        $order = $orderService->transitionStatus($order, OrderStatus::Paid);

        $delivered = $deliveryService->fulfillOrder($order);
        $this->assertSame(OrderStatus::Delivered, $delivered->status);

        $item = $delivered->items->first();
        $this->assertSame('FKW-ORD-777', $item->external_order_id);
        $this->assertSame(1, $item->delivered_quantity);

        $inv = DigitalInventory::query()->where('order_item_id', $item->id)->firstOrFail();
        $this->assertSame(InventoryStatus::Delivered, $inv->status);
        $this->assertSame('APPL-VOUCHER-7788-9900', Crypt::decryptString($inv->code_encrypted));

        // API Failure fallback case -> ManualReview
        $created2 = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]]);
        $order2 = $orderService->transitionStatus($created2['order'], OrderStatus::PendingPayment);
        $order2 = $orderService->transitionStatus($order2, OrderStatus::Paid);

        $manualOrder = $deliveryService->fulfillOrder($order2);
        $this->assertSame(OrderStatus::ManualReview, $manualOrder->status);
    }

    public function test_fkwallet_multi_currency_auto_select_and_delayed_balance_retry(): void
    {
        $this->seed();
        $this->fakeFkWalletKeys();

        $category = Category::firstOrFail();
        $product = Product::create([
            'category_id' => $category->id,
            'external_provider' => 'fkwallet',
            'external_id' => '3001',
            'sku' => 'FKW-3001',
            'slug' => 'psn-tr-250-3001',
            'name' => ['en' => 'PSN TR 250 TRY'],
            'description' => ['en' => 'PSN TR voucher'],
            'region' => 'TR',
            'price_usd' => '5.78',
            'cost_usd' => '5.00',
            'external_price_currency' => 'RUB',
            'external_price_raw' => '410.00',
            'delivery_mode' => DeliveryMode::FkWalletApi,
            'is_active' => true,
            'is_demo' => false,
        ]);

        $customer = Customer::create([
            'name' => 'Retry Customer',
            'email' => 'retry-buyer@example.com',
            'status' => CustomerStatus::Active,
        ]);

        /** @var OrderService $orderService */
        $orderService = app(OrderService::class);
        /** @var DigitalDeliveryService $deliveryService */
        $deliveryService = app(DigitalDeliveryService::class);

        $walletRub = 4984.69;
        $capturedCurrencyIds = [];
        $opCreateCalls = 0;

        Http::fake(function ($request) use (&$walletRub, &$capturedCurrencyIds, &$opCreateCalls) {
            $url = $request->url();

            if (str_contains($url, '/currencies')) {
                return Http::response([
                    'status' => 'ok',
                    'data' => [
                        ['id' => 1, 'code' => 'RUB', 'course' => 1],
                        ['id' => 2, 'code' => 'USD', 'course' => 82.0],
                        ['id' => 11, 'code' => 'USDT', 'course' => 86.0],
                    ],
                ], 200);
            }

            if (str_contains($url, '/balance')) {
                return Http::response([
                    'status' => 'ok',
                    'data' => [
                        ['currency_code' => 'USD', 'value' => 0],
                        ['currency_code' => 'USDT', 'value' => 0],
                        ['currency_code' => 'RUB', 'value' => $walletRub],
                    ],
                ], 200);
            }

            if (str_contains($url, '/op/create')) {
                $opCreateCalls++;
                $payload = json_decode($request->body(), true) ?: [];
                $capturedCurrencyIds[] = (int) ($payload['currency_id'] ?? 0);

                return Http::response([
                    'status' => 'ok',
                    'data' => [
                        'order_id' => 'FKW-MULTI-' . $opCreateCalls,
                        'status' => 'completed',
                        'code' => 'PSN-RETRY-CODE-' . $opCreateCalls,
                    ],
                ], 200);
            }

            return Http::response(['status' => 'error'], 404);
        });

        // Case 1: USD is 0, RUB has 4984.69 -> auto-selects currency_id 1 (RUB)
        $c1 = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]]);
        $o1 = $orderService->transitionStatus($c1['order'], OrderStatus::PendingPayment);
        $o1 = $orderService->transitionStatus($o1, OrderStatus::Paid);
        $d1 = $deliveryService->fulfillOrder($o1);

        $this->assertSame(OrderStatus::Delivered, $d1->status);
        $this->assertSame([1], $capturedCurrencyIds);

        // Case 2: All balances are 0 -> stays in Processing without calling op/create
        $walletRub = 0.0;
        $c2 = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]]);
        $o2 = $orderService->transitionStatus($c2['order'], OrderStatus::PendingPayment);
        $o2 = $orderService->transitionStatus($o2, OrderStatus::Paid);
        $p2 = $deliveryService->fulfillOrder($o2);

        $this->assertSame(OrderStatus::Processing, $p2->status);
        $this->assertSame(1, $opCreateCalls);

        // Auto-payout arrives in RUB -> retry command fulfills automatically
        $walletRub = 500.0;
        $this->artisan('orders:retry-fkwallet-fulfillment')->assertExitCode(0);
        $this->assertSame(OrderStatus::Delivered, $o2->fresh()->status);
        $this->assertSame(2, $opCreateCalls);
        $this->assertSame([1, 1], $capturedCurrencyIds);

        $inv2 = DigitalInventory::query()->where('order_item_id', $o2->fresh()->items->first()->id)->firstOrFail();
        $this->assertSame('PSN-RETRY-CODE-2', Crypt::decryptString($inv2->code_encrypted));

        // Case 3: Order exceeded retry window (4h ago) with zero balance -> escalates to ManualReview
        $walletRub = 0.0;
        $c3 = $orderService->createOrder($customer, [['product_id' => $product->id, 'quantity' => 1]]);
        $o3 = $orderService->transitionStatus($c3['order'], OrderStatus::PendingPayment);
        $o3 = $orderService->transitionStatus($o3, OrderStatus::Paid);
        $o3 = $orderService->transitionStatus($o3, OrderStatus::Processing);
        $o3->forceFill(['paid_at' => now()->subHours(4)])->save();

        $this->artisan('orders:retry-fkwallet-fulfillment')->assertExitCode(0);
        $this->assertSame(OrderStatus::ManualReview, $o3->fresh()->status);
        $this->assertSame(2, $opCreateCalls);
    }

    public function test_storefront_catalog_in_stock_includes_fkwallet_api_and_exposes_image_url(): void
    {
        $this->seed();
        $category = Category::firstOrFail();

        Product::create([
            'category_id' => $category->id,
            'external_provider' => 'fkwallet',
            'external_id' => '5050',
            'sku' => 'FKW-5050',
            'slug' => 'chatgpt-plus-5050',
            'name' => ['en' => 'ChatGPT Plus Subscription'],
            'description' => ['en' => 'ChatGPT Plus via FKWallet'],
            'region' => 'Global',
            'price_usd' => '22.00',
            'delivery_mode' => DeliveryMode::FkWalletApi,
            'image_url' => 'https://cdn.fkwallet.io/images/chatgpt.png',
            'is_active' => true,
            'is_demo' => false,
        ]);

        $this->get('/en/catalog?in_stock=1&q=ChatGPT')
            ->assertStatus(200)
            ->assertSee('ChatGPT Plus Subscription')
            ->assertSee('https://cdn.fkwallet.io/images/chatgpt.png', false);

        $this->getJson('/api/v1/catalog')
            ->assertStatus(200)
            ->assertJsonFragment([
                'sku' => 'FKW-5050',
                'image_url' => 'https://cdn.fkwallet.io/images/chatgpt.png',
                'in_stock' => true,
            ]);
    }
}
