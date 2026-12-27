<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\DeliveryMode;
use App\Enums\DeliveryStatus;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Filament\Widgets\StoreOverviewStatsWidget;
use App\Models\User;
use App\Services\Security\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function createSuperAdmin(): User
    {
        return User::query()->create([
            'name' => 'VaultKey Admin',
            'email' => 'admin@vaultkeydigital.test',
            'password' => Hash::make('StrongPass123!'),
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
            'two_factor_secret' => app(TwoFactorService::class)->generateSecret(),
            'two_factor_recovery_codes' => ['AAAAA-BBBBB'],
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_admin_panel_defaults_to_russian_and_shows_switcher(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin');

        $response->assertOk();
        $response->assertSee('lang="ru"', false);
        $response->assertSee('Инфопанель', false);
        $response->assertSee('Продажи и CRM', false);
        $response->assertSee('Заказы', false);
        $response->assertSee('Товары', false);
        $response->assertSee('Настройки', false);
        $response->assertSee('/admin/locale', false);
        $response->assertSee('RU', false);
        $response->assertSee('EN', false);

        App::setLocale('ru');
        Livewire::actingAs($admin)
            ->test(StoreOverviewStatsWidget::class)
            ->assertSee('Реальная выручка (USD)');
    }

    public function test_admin_login_page_defaults_to_russian(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('Войти', false);
        $response->assertSee('Пароль', false);
    }

    public function test_admin_locale_can_switch_to_english(): void
    {
        $admin = $this->createSuperAdmin();

        $switchEn = $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true])
            ->from('/admin')
            ->post('/admin/locale', ['locale' => 'en']);

        $switchEn->assertRedirect('/admin');
        $switchEn->assertSessionHas('admin_locale', 'en');
        $switchEn->assertCookie('admin_locale', 'en');

        $enPage = $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true, 'admin_locale' => 'en'])
            ->get('/admin');

        $enPage->assertOk();
        $enPage->assertSee('lang="en"', false);
        $enPage->assertSee('Dashboard', false);
        $enPage->assertSee('Orders', false);
        $enPage->assertSee('Products', false);
        $enPage->assertSee('Settings', false);

        App::setLocale('en');
        Livewire::actingAs($admin)
            ->test(StoreOverviewStatsWidget::class)
            ->assertSee('Real Revenue (USD)');
    }

    public function test_admin_locale_can_switch_back_to_russian(): void
    {
        $admin = $this->createSuperAdmin();

        $switchRu = $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true, 'admin_locale' => 'en'])
            ->from('/admin')
            ->post('/admin/locale', ['locale' => 'ru']);

        $switchRu->assertRedirect('/admin');
        $switchRu->assertSessionHas('admin_locale', 'ru');
        $switchRu->assertCookie('admin_locale', 'ru');

        $ruPage = $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true, 'admin_locale' => 'ru'])
            ->get('/admin');

        $ruPage->assertOk();
        $ruPage->assertSee('lang="ru"', false);
        $ruPage->assertSee('Инфопанель', false);
        $ruPage->assertSee('Заказы', false);
        $ruPage->assertSee('Товары', false);
        $ruPage->assertSee('Настройки', false);
    }

    public function test_invalid_admin_locale_is_rejected(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true])
            ->from('/admin')
            ->post('/admin/locale', ['locale' => 'xx']);

        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors('locale');
    }

    public function test_storefront_en_stays_english_after_admin_uses_russian(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true, 'admin_locale' => 'ru'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('Инфопанель', false);

        $storeEn = $this->withSession(['admin_locale' => 'ru'])
            ->get('/en');

        $storeEn->assertOk();
        $storeEn->assertSee('lang="en"', false);
    }

    public function test_all_enums_return_english_and_russian_labels(): void
    {
        App::setLocale('en');
        $this->assertSame('Pending Payment', OrderStatus::PendingPayment->label());
        $this->assertSame('Paid', PaymentStatus::Paid->label());
        $this->assertSame('Manual Required', DeliveryStatus::ManualRequired->label());
        $this->assertSame('Automatic', DeliveryMode::Auto->label());
        $this->assertSame('Available', InventoryStatus::Available->label());
        $this->assertSame('Under Review', RefundStatus::UnderReview->label());
        $this->assertSame('Waiting Customer', TicketStatus::WaitingCustomer->label());
        $this->assertSame('Flagged', CustomerStatus::Flagged->label());
        $this->assertSame('Super Admin', UserRole::SuperAdmin->label());

        App::setLocale('ru');
        $this->assertSame('Ожидает оплаты', OrderStatus::PendingPayment->label());
        $this->assertSame('Оплачен', PaymentStatus::Paid->label());
        $this->assertSame('Нужна ручная выдача', DeliveryStatus::ManualRequired->label());
        $this->assertSame('Автоматическая', DeliveryMode::Auto->label());
        $this->assertSame('Доступен', InventoryStatus::Available->label());
        $this->assertSame('На проверке', RefundStatus::UnderReview->label());
        $this->assertSame('Ждём клиента', TicketStatus::WaitingCustomer->label());
        $this->assertSame('На контроле', CustomerStatus::Flagged->label());
        $this->assertSame('Супер-админ', UserRole::SuperAdmin->label());
    }
}
