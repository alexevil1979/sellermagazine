<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DigitalInventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\VfAudience;
use App\Models\VfCampaign;
use App\Models\VfCategory;
use App\Models\VfCharacter;
use App\Models\VfGenre;
use App\Models\VfLanguage;
use App\Models\VfPublication;
use App\Models\VfPublicationMetric;
use App\Models\VfScenario;
use App\Policies\AuditLogPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\DigitalInventoryPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PaymentGatewayPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ProductPolicy;
use App\Policies\RefundPolicy;
use App\Policies\SettingPolicy;
use App\Policies\SupplierPolicy;
use App\Policies\SupplierPurchasePolicy;
use App\Policies\SupportTicketPolicy;
use App\Policies\UserPolicy;
use App\Policies\VideoFactoryPolicy;
use App\Services\Security\TwoFactorService;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(PaymentGateway::class, PaymentGatewayPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);
        Gate::policy(SupplierPurchase::class, SupplierPurchasePolicy::class);
        Gate::policy(DigitalInventory::class, DigitalInventoryPolicy::class);
        Gate::policy(Refund::class, RefundPolicy::class);
        Gate::policy(SupportTicket::class, SupportTicketPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(VfCategory::class, VideoFactoryPolicy::class);
        Gate::policy(VfGenre::class, VideoFactoryPolicy::class);
        Gate::policy(VfAudience::class, VideoFactoryPolicy::class);
        Gate::policy(VfLanguage::class, VideoFactoryPolicy::class);
        Gate::policy(VfCharacter::class, VideoFactoryPolicy::class);
        Gate::policy(VfCampaign::class, VideoFactoryPolicy::class);
        Gate::policy(VfScenario::class, VideoFactoryPolicy::class);
        Gate::policy(VfPublication::class, VideoFactoryPolicy::class);
        Gate::policy(VfPublicationMetric::class, VideoFactoryPolicy::class);

        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('order-lookup', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('support', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('webhook', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('telegram-webhook', fn (Request $request) => Limit::perMinute(300)->by($request->ip()));
        RateLimiter::for('telegram-api', function (Request $request) {
            $tgUser = $request->attributes->get('telegram_user');
            $key = $tgUser?->telegram_id ? 'tg:' . $tgUser->telegram_id : 'ip:' . $request->ip();

            return Limit::perMinute(max(30, (int) config('telegram.rate_limit_per_minute', 90)))->by($key);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->guard === 'web' || $event->user instanceof User) {
                Cookie::queue(app(TwoFactorService::class)->forgetTrustCookie());
            }
        });
    }
}
