<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_six_locales_render_home_and_catalog_with_proper_direction(): void
    {
        $this->seed();

        $locales = [
            'en' => ['dir' => 'ltr', 'lang' => 'en'],
            'ru' => ['dir' => 'ltr', 'lang' => 'ru'],
            'zh' => ['dir' => 'ltr', 'lang' => 'zh-Hans'],
            'tr' => ['dir' => 'ltr', 'lang' => 'tr'],
            'fa' => ['dir' => 'rtl', 'lang' => 'fa'],
            'ar' => ['dir' => 'rtl', 'lang' => 'ar'],
        ];

        foreach ($locales as $code => $meta) {
            $home = $this->get("/{$code}");
            $home->assertStatus(200);
            $home->assertSee('dir="' . $meta['dir'] . '"', false);
            $home->assertSee('lang="' . $meta['lang'] . '"', false);
            $home->assertSee('hreflang="fa-IR"', false);

            $catalog = $this->get("/{$code}/catalog");
            $catalog->assertStatus(200);
            $catalog->assertSee('USD');
        }
    }

    public function test_all_public_sections_and_product_schema_org_render_properly(): void
    {
        $this->seed();

        $product = Product::query()->where('is_active', true)->firstOrFail();

        $pages = [
            '/en/catalog',
            '/en/catalog/playstation-store-gift-cards',
            "/en/product/{$product->slug}",
            '/en/how-to-buy',
            '/en/order-lookup',
            '/en/faq',
            '/en/contacts',
            '/en/privacy-policy',
            '/en/terms-of-sale',
            '/en/refund-policy',
        ];

        foreach ($pages as $url) {
            $this->get($url)->assertStatus(200);
        }

        $productPage = $this->get("/en/product/{$product->slug}");
        $productPage->assertSee('application/ld+json', false);
        $productPage->assertSee('https://schema.org', false);
        $productPage->assertSee('https://schema.org/InStock', false);
        $productPage->assertSee($product->sku);
    }

    public function test_catalog_supports_ajax_json_filtering(): void
    {
        $this->seed();

        $response = $this->getJson('/en/catalog?region=TR&in_stock=1');
        $response->assertStatus(200);
        $response->assertJsonStructure(['html', 'total']);
        $this->assertGreaterThanOrEqual(1, $response->json('total'));
    }

    public function test_predictive_catalog_api_search_and_2027_vault_sections_render(): void
    {
        $this->seed();

        $home = $this->get('/en');
        $home->assertStatus(200)
            ->assertSee('vk-hero-vault-card')
            ->assertSee('vkCommandSearchModal')
            ->assertSee('Encrypted Vault Security Center')
            ->assertSee('favicon.svg', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('site.webmanifest', false)
            ->assertSee('og-image.png', false);

        $this->get('/admin/login')
            ->assertStatus(200)
            ->assertSee('favicon.svg', false);

        $product = Product::query()->where('is_active', true)->firstOrFail();

        $apiSearch = $this->getJson('/api/v1/catalog?locale=en&limit=5&q=' . urlencode($product->sku));
        $apiSearch->assertStatus(200)
            ->assertJsonFragment(['sku' => $product->sku]);
    }
}
