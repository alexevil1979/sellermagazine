<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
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

    public function test_hreflang_x_default_and_product_seo_title_and_json_ld_schemas(): void
    {
        $this->seed();

        $product = Product::query()->with('category')->where('is_active', true)->firstOrFail();
        $expectedEnUrl = route('store.product', ['locale' => 'en', 'slug' => $product->slug]);

        $response = $this->get("/ru/product/{$product->slug}");
        $response->assertStatus(200)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="' . $expectedEnUrl . '">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"OfferShippingDetails"', false)
            ->assertSee('"shippingDestination"', false)
            ->assertSee('"@type":"DefinedRegion"', false)
            ->assertSee('"applicableCountry"', false)
            ->assertSee('ReturnByMail', false)
            ->assertSee('FreeReturn', false)
            ->assertSee('Купить ', false);

        $page2 = $this->get('/ru/catalog?page=2');
        $page2->assertStatus(200)
            ->assertSee('Стр. 2', false)
            ->assertSee('<link rel="canonical" href="' . url('/ru/catalog?page=2') . '">', false)
            ->assertSee('<link rel="alternate" hreflang="ru" href="' . url('/ru/catalog?page=2') . '">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="' . url('/en/catalog?page=2') . '">', false);
    }

    public function test_stateless_robots_and_sitemaps_emit_no_cookies_and_support_noindex_mode(): void
    {
        $this->seed();

        $robots = $this->get('/robots.txt');
        $robots->assertStatus(200)
            ->assertSee('Disallow: /*/login')
            ->assertSee('Disallow: /*/order-lookup')
            ->assertSee('Disallow: /*?sort=');
        $this->assertCount(0, $robots->headers->getCookies());

        foreach (['/sitemap.xml', '/sitemaps/static.xml', '/sitemaps/categories.xml', '/sitemaps/guides.xml'] as $uri) {
            $res = $this->get($uri);
            $res->assertStatus(200);
            $this->assertCount(0, $res->headers->getCookies());
        }

        config()->set('store.noindex_site', true);

        $this->get('/en')
            ->assertStatus(200)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/robots.txt')
            ->assertStatus(200)
            ->assertSee("Disallow: /");
    }

    public function test_brand_region_landing_filtered_noindex_and_eeat_guides(): void
    {
        $this->seed();

        $product = Product::query()->with('category')->where('is_active', true)->firstOrFail();
        $lowerRegion = strtolower((string) $product->region);

        if ($product->region !== $lowerRegion) {
            $this->get("/en/catalog/{$product->category->slug}/{$product->region}")
                ->assertStatus(301)
                ->assertRedirect("/en/catalog/{$product->category->slug}/{$lowerRegion}");
        }

        $this->get("/en/catalog/{$product->category->slug}/{$lowerRegion}")
            ->assertStatus(200)
            ->assertSee('"@type":"AggregateOffer"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->get('/en/catalog?sort=price_asc')
            ->assertStatus(200)
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get('/en/about')->assertStatus(200)->assertSee('VaultKey Digital');
        $this->get('/ru/security')->assertStatus(200)->assertSee('AES-256');
        $this->get('/en/guides')->assertStatus(200)->assertSee('PlayStation');

        $this->get('/ru/guides/how-to-check-psn-account-region')
            ->assertStatus(200)
            ->assertSee('"@type":"Article"', false)
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_all_six_locales_native_seo_guides_pages_and_catalog_backfill(): void
    {
        $this->seed();

        $this->get('/')
            ->assertStatus(301)
            ->assertRedirect('/en');

        $this->artisan('seo:localize-catalog')->assertExitCode(0);

        $localizedProduct = Product::query()->where('is_active', true)->firstOrFail();
        $this->assertNotSame(
            $localizedProduct->t('description', 'en'),
            $localizedProduct->t('description', 'zh')
        );
        $this->assertNotSame(
            $localizedProduct->t('description', 'en'),
            $localizedProduct->t('description', 'tr')
        );
        $this->assertNotSame(
            $localizedProduct->t('description', 'en'),
            $localizedProduct->t('description', 'fa')
        );
        $this->assertNotSame(
            $localizedProduct->t('description', 'en'),
            $localizedProduct->t('description', 'ar')
        );

        $localeAssertions = [
            'en' => ['guideTitle' => '30 Seconds', 'aboutNeedle' => 'independent international digital distribution'],
            'ru' => ['guideTitle' => 'Как проверить регион', 'aboutNeedle' => 'независимая международная платформа'],
            'zh' => ['guideTitle' => 'PlayStation (PSN) 账号所属地区', 'aboutNeedle' => '独立的国际数字商品分发平台'],
            'tr' => ['guideTitle' => '30 Saniyede Kontrol Etme', 'aboutNeedle' => 'bağımsız uluslararası dijital dağıtım'],
            'fa' => ['guideTitle' => 'نحوه بررسی ریجن اکانت', 'aboutNeedle' => 'پلتفرم مستقل بین‌المللی'],
            'ar' => ['guideTitle' => 'كيفية التحقق من منطقة حساب', 'aboutNeedle' => 'منصة دولية مستقلة'],
        ];

        foreach ($localeAssertions as $locale => $expected) {
            $this->get("/{$locale}")->assertStatus(200);
            $this->get("/{$locale}/about")->assertStatus(200)->assertSee($expected['aboutNeedle']);
            $this->get("/{$locale}/security")->assertStatus(200)->assertSee('AES-256');
            $this->get("/{$locale}/guides")->assertStatus(200)->assertSee($expected['guideTitle']);
            $this->get("/{$locale}/guides/how-to-check-psn-account-region")
                ->assertStatus(200)
                ->assertSee($expected['guideTitle']);
        }

        $catsXml = $this->get('/sitemaps/categories.xml')->assertStatus(200)->getContent();
        $this->assertStringContainsString('/' . $localizedProduct->category->slug . '/' . strtolower((string) $localizedProduct->region), $catsXml);
        $this->assertStringNotContainsString('/' . $localizedProduct->category->slug . '/' . strtoupper((string) $localizedProduct->region), $catsXml);
    }

    public function test_yandex_webmaster_meta_and_metrika_counter_render_when_configured(): void
    {
        $this->get('/en')
            ->assertStatus(200)
            ->assertDontSee('yandex-verification', false)
            ->assertDontSee('mc.yandex.ru/metrika/tag.js', false);

        $settings = app(\App\Services\Settings\SettingsService::class);
        $settings->set('seo.yandex_verification', 'abc123verify', 'seo');
        $settings->set('seo.yandex_metrika_id', '98765432', 'seo');

        foreach (['/en', '/ru'] as $path) {
            $this->get($path)
                ->assertStatus(200)
                ->assertSee('<meta name="yandex-verification" content="abc123verify">', false)
                ->assertSee('https://mc.yandex.ru/metrika/tag.js', false)
                ->assertSee("ym(98765432, 'init'", false)
                ->assertSee('https://mc.yandex.ru/watch/98765432', false);
        }

        $this->get('/robots.txt')
            ->assertStatus(200)
            ->assertSee('Clean-param: utm_source', false);
    }
}
