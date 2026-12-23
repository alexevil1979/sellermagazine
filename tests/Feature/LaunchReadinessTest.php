<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Models\Category;
use App\Models\DigitalInventory;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_moderation_ready_legal_pages_render_structured_sections_and_contacts(): void
    {
        $this->seed();
        $expectedEmail = (string) config('store.support_email');

        $this->get('/en/terms-of-sale')
            ->assertStatus(200)
            ->assertSee('1. Independent Reseller Status & USD Pricing')
            ->assertSee($expectedEmail);

        $this->get('/ru/refund-policy')
            ->assertStatus(200)
            ->assertSee('1. Основания для возврата')
            ->assertSee($expectedEmail);

        $this->get('/en/privacy-policy')
            ->assertStatus(200)
            ->assertSee('2. Encryption & Storage Security')
            ->assertSee('14. Final Provisions & Contact Information');

        $this->get('/ru/terms-of-sale')
            ->assertStatus(200)
            ->assertSee('Публичная оферта')
            ->assertSee('12. Разрешение споров, уведомления и контакты поддержки')
            ->assertSee(url('/'));

        $this->get('/ru/privacy-policy')
            ->assertStatus(200)
            ->assertSee('152-ФЗ')
            ->assertSee('14. Заключительные положения и контакты');

        foreach (['en', 'ru', 'zh', 'tr', 'fa', 'ar'] as $locale) {
            $this->get("/{$locale}/terms-of-sale")->assertStatus(200);
            $this->get("/{$locale}/privacy-policy")->assertStatus(200);
            $this->get("/{$locale}/refund-policy")->assertStatus(200);
        }
    }

    public function test_merchant_domain_verification_meta_and_file_endpoints_work(): void
    {
        $this->seed();

        /** @var SettingsService $settings */
        $settings = app(SettingsService::class);
        $settings->set('payments.verification_meta', 'fk-meta-token-9988', 'payments');
        $settings->set('payments.verification_filename', 'fk_verify_12345.html', 'payments');
        $settings->set('payments.verification_content', 'fk-verification-ok-12345', 'payments');

        $this->get('/en')
            ->assertStatus(200)
            ->assertSee('<meta name="freekassa-verification" content="fk-meta-token-9988">', false);

        $this->get('/fk_verify_12345.html')
            ->assertStatus(200)
            ->assertSee('fk-verification-ok-12345');

        $this->get('/fk-verify/fk_verify_12345.html')
            ->assertStatus(200)
            ->assertSee('fk-verification-ok-12345');

        $this->get('/unknown_verify_file.html')->assertStatus(404);
    }

    public function test_prepare_production_command_purges_demo_only_and_preserves_real_data(): void
    {
        $this->seed();

        $category = Category::firstOrFail();
        $realProduct = Product::create([
            'category_id' => $category->id,
            'sku' => 'REAL-PROD-01',
            'slug' => 'real-prod-01',
            'name' => ['en' => 'Real Product'],
            'description' => ['en' => 'Real description'],
            'region' => 'US',
            'price_usd' => '10.00',
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
            'is_demo' => false,
        ]);
        app(DigitalInventoryService::class)->addCode($realProduct, 'REAL-LAUNCH-KEY-9999', isDemo: false);

        $this->assertGreaterThan(0, Product::where('is_demo', true)->count());
        $this->assertGreaterThan(0, DigitalInventory::where('is_demo', true)->count());

        $this->artisan('store:prepare-production', [
            '--purge-demo' => true,
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertSame(0, Product::where('is_demo', true)->count());
        $this->assertSame(0, DigitalInventory::where('is_demo', true)->count());
        $this->assertSame(1, Product::where('is_demo', false)->count());
        $this->assertSame(1, DigitalInventory::where('is_demo', false)->count());
        $this->assertSame(5, Category::count());
        $this->assertSame(1, User::count());
    }
}
