<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Models\Category;
use App\Models\Product;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Telegram\TelegramInitDataValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelegramCatalogAndSearchTest extends TestCase
{
    use RefreshDatabase;

    private string $botToken = '123456:CATALOG_TEST_TOKEN';
    private string $initData;

    protected function setUp(): void
    {
        parent::setUp();
        config(['telegram.bot_token' => $this->botToken]);
        $this->initData = TelegramInitDataValidator::signForTesting(['id' => 300100, 'first_name' => 'Sam'], $this->botToken);

        $steamCat = Category::create(['slug' => 'steam-keys', 'name' => ['en' => 'Steam', 'ru' => 'Steam'], 'is_active' => true]);
        $esimCat = Category::create(['slug' => 'travel-esim', 'name' => ['en' => 'eSIM', 'ru' => 'eSIM'], 'is_active' => true]);

        $steam = Product::create([
            'category_id' => $steamCat->id,
            'sku' => 'STM-10-TR',
            'slug' => 'steam-10-tr',
            'name' => ['en' => 'Steam Wallet $10 TR'],
            'description' => ['en' => 'Turkey Steam card'],
            'region' => 'TR',
            'price_usd' => 11.50,
            'delivery_mode' => DeliveryMode::Auto,
            'is_featured' => true,
            'is_active' => true,
        ]);
        app(DigitalInventoryService::class)->addCode($steam, 'STEAM-TEST-CODE-0001');

        Product::create([
            'category_id' => $steamCat->id,
            'sku' => 'STM-50-US',
            'slug' => 'steam-50-us',
            'name' => ['en' => 'Steam Manual $50 US'],
            'description' => ['en' => 'Manual US card'],
            'region' => 'US',
            'price_usd' => 52.00,
            'delivery_mode' => DeliveryMode::Manual,
            'manual_in_stock' => true,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $esimCat->id,
            'sku' => 'ESIM-TR-10GB',
            'slug' => 'esim-tr-10gb',
            'name' => ['en' => 'Turkey eSIM 10GB 30 Days Data Only'],
            'description' => ['en' => 'Travel eSIM'],
            'region' => 'TR',
            'denomination' => '10GB',
            'price_usd' => 14.00,
            'delivery_mode' => DeliveryMode::FkWalletApi,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $esimCat->id,
            'sku' => 'ESIM-EU-5GB-VS',
            'slug' => 'esim-eu-5gb-vs',
            'name' => ['en' => 'Europe eSIM 5GB 15 Days Voice SMS'],
            'description' => ['en' => 'Travel eSIM with voice and SMS'],
            'region' => 'EU',
            'denomination' => '5GB',
            'price_usd' => 19.00,
            'delivery_mode' => DeliveryMode::FkWalletApi,
            'is_active' => true,
        ]);
    }

    public function test_dynamic_sections_search_filters_esim_facets_sorting_and_pagination(): void
    {
        $boot = $this->withHeaders(['X-Telegram-Init-Data' => $this->initData])
            ->getJson('/api/v1/tg/bootstrap')
            ->assertOk();

        $sections = collect($boot->json('sections'))->keyBy('key');
        $this->assertSame(4, $sections['all']['count']);
        $this->assertSame(2, $sections['games']['count']);
        $this->assertSame(2, $sections['esim']['count']);

        // Search by SKU
        $this->withHeaders(['X-Telegram-Init-Data' => $this->initData])
            ->getJson('/api/v1/tg/catalog?q=STM-10-TR')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.sku', 'STM-10-TR');

        // Instant only filter excludes Manual
        $this->withHeaders(['X-Telegram-Init-Data' => $this->initData])
            ->getJson('/api/v1/tg/catalog?instant_only=1&in_stock=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        // Price sort descending + pagination
        $page1 = $this->withHeaders(['X-Telegram-Init-Data' => $this->initData])
            ->getJson('/api/v1/tg/catalog?sort=price_desc&limit=2&page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.sku', 'STM-50-US');
        $this->assertCount(2, $page1->json('data'));

        // eSIM facets & filters
        $esimResp = $this->withHeaders(['X-Telegram-Init-Data' => $this->initData])
            ->getJson('/api/v1/tg/catalog?section=esim&esim_plan=data_voice_sms')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.sku', 'ESIM-EU-5GB-VS');
        $this->assertNotEmpty($esimResp->json('facets.esim.data_tiers'));

        // Product details + related
        $productId = (int) Product::query()->where('sku', 'STM-10-TR')->value('id');
        $this->withHeaders(['X-Telegram-Init-Data' => $this->initData])
            ->getJson("/api/v1/tg/products/{$productId}")
            ->assertOk()
            ->assertJsonPath('data.delivery_badge', 'instant')
            ->assertJsonPath('data.region', 'TR');

        // Guide article lookup via guide:<slug> key
        $this->withHeaders(['X-Telegram-Init-Data' => $this->initData])
            ->getJson('/api/v1/tg/help?topic=guide:valorant-points-vp-redeem-without-region-error')
            ->assertOk()
            ->assertJsonPath('article.key', 'guide:valorant-points-vp-redeem-without-region-error');

        // Games section maps real production game slugs like lol-941 and freefire-56
        $lolCat = Category::create(['slug' => 'lol-941', 'name' => ['en' => 'League of Legends'], 'is_active' => true]);
        Product::create([
            'category_id' => $lolCat->id,
            'sku' => 'LOL-RP-1',
            'slug' => 'lol-rp-1',
            'name' => ['en' => 'LoL RP'],
            'description' => ['en' => 'RP'],
            'region' => 'EU',
            'price_usd' => 10.00,
            'delivery_mode' => DeliveryMode::FkWalletApi,
            'is_active' => true,
        ]);
        $ffCat = Category::create(['slug' => 'freefire-56', 'name' => ['en' => 'Free Fire CIS'], 'is_active' => true]);
        Product::create([
            'category_id' => $ffCat->id,
            'sku' => 'FF-100',
            'slug' => 'ff-100',
            'name' => ['en' => 'Free Fire Diamonds'],
            'description' => ['en' => 'Diamonds'],
            'region' => 'CIS',
            'price_usd' => 2.00,
            'delivery_mode' => DeliveryMode::FkWalletApi,
            'is_active' => true,
        ]);

        $reBoot = $this->withHeaders(['X-Telegram-Init-Data' => $this->initData])
            ->getJson('/api/v1/tg/bootstrap')
            ->assertOk();
        $reSections = collect($reBoot->json('sections'))->keyBy('key');
        $this->assertSame(4, $reSections['games']['count']);
    }
}
