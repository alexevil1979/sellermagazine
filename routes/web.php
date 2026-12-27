<?php

use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\CustomerAuthController;
use App\Http\Controllers\Web\GuideController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\OrderLookupController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\SitemapController;
use App\Http\Controllers\Web\SupportController;
use App\Http\Controllers\Web\VerificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$statelessMiddlewares = [
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
];

Route::withoutMiddleware($statelessMiddlewares)->group(function () {
    Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('seo.sitemap');
    Route::get('/sitemaps/static.xml', [SitemapController::class, 'staticSitemap'])->name('seo.sitemap.static');
    Route::get('/sitemaps/categories.xml', [SitemapController::class, 'categoriesSitemap'])->name('seo.sitemap.categories');
    Route::get('/sitemaps/guides.xml', [SitemapController::class, 'guidesSitemap'])->name('seo.sitemap.guides');
    Route::get('/sitemaps/products-{locale}-{page}.xml', [SitemapController::class, 'productsSitemap'])
        ->whereIn('locale', ['en', 'ru', 'zh', 'tr', 'fa', 'ar'])
        ->whereNumber('page')
        ->name('seo.sitemap.products');
    Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');
});

Route::get('/', function (Request $request) {
    $supported = array_keys(config('store.locales', ['en' => []]));
    $sessionLocale = $request->session()->get('locale');
    if (is_string($sessionLocale) && in_array($sessionLocale, $supported, true)) {
        return redirect()->route('store.home', ['locale' => $sessionLocale], 302);
    }

    return redirect()->route('store.home', ['locale' => config('store.default_locale', 'en')], 301);
})->name('root.redirect');

Route::prefix('{locale}')
    ->whereIn('locale', ['en', 'ru', 'zh', 'tr', 'fa', 'ar'])
    ->middleware(['set-locale'])
    ->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('store.home');

        Route::get('/catalog', [CatalogController::class, 'index'])->name('store.catalog');
        Route::get('/catalog/{categorySlug}', [CatalogController::class, 'category'])->name('store.category');
        Route::get('/catalog/{categorySlug}/{region}', [CatalogController::class, 'categoryRegion'])
            ->where('region', '[A-Za-z0-9_-]{2,20}')
            ->name('store.category.region');
        Route::get('/product/{slug}', [ProductController::class, 'show'])->name('store.product');

        Route::get('/checkout/{slug}', [CheckoutController::class, 'show'])->name('store.checkout');
        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->middleware('throttle:checkout')
            ->name('store.checkout.store');

        Route::get('/order-lookup', [OrderLookupController::class, 'index'])->name('store.order-lookup');
        Route::post('/order-lookup', [OrderLookupController::class, 'lookup'])
            ->middleware('throttle:order-lookup')
            ->name('store.order-lookup.submit');
        Route::get('/orders/{orderNumber}', [OrderLookupController::class, 'show'])->name('store.order.show');
        Route::post('/orders/{orderNumber}/pay', [PaymentController::class, 'pay'])
            ->middleware('throttle:checkout')
            ->name('store.order.pay');
        Route::get('/payment/return/{result}', [PaymentController::class, 'handleReturn'])
            ->whereIn('result', ['success', 'fail'])
            ->name('store.payment.return');

        Route::get('/how-to-buy', [PageController::class, 'howToBuy'])->name('store.how-to-buy');
        Route::get('/faq', [PageController::class, 'faq'])->name('store.faq');
        Route::get('/about', [PageController::class, 'about'])->name('store.about');
        Route::get('/security', [PageController::class, 'security'])->name('store.security');
        Route::get('/guides', [GuideController::class, 'index'])->name('store.guides');
        Route::get('/guides/{slug}', [GuideController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('store.guides.show');

        Route::get('/contacts', [SupportController::class, 'index'])->name('store.contacts');
        Route::post('/contacts', [SupportController::class, 'store'])
            ->middleware('throttle:support')
            ->name('store.contacts.store');

        Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('store.privacy');
        Route::get('/terms-of-sale', [PageController::class, 'terms'])->name('store.terms');
        Route::get('/refund-policy', [PageController::class, 'refunds'])->name('store.refunds');

        Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('store.login');
        Route::post('/login', [CustomerAuthController::class, 'login'])->name('store.login.submit');
        Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('store.register');
        Route::post('/register', [CustomerAuthController::class, 'register'])->name('store.register.submit');
        Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('store.logout');

        Route::middleware('auth:customer')->group(function () {
            Route::get('/account', [AccountController::class, 'index'])->name('store.account');
            Route::post('/account/orders/{orderNumber}/refund', [AccountController::class, 'requestRefund'])
                ->name('store.account.refund');
        });
    });

Route::post('/' . config('admin.path', 'admin') . '/locale', [\App\Http\Controllers\Admin\AdminLocaleController::class, 'switch'])
    ->middleware(['web', \App\Http\Middleware\AdminIpWhitelistMiddleware::class])
    ->name('admin.locale.switch');

Route::prefix(config('admin.path', 'admin') . '/2fa')
    ->middleware(['web', \App\Http\Middleware\AdminIpWhitelistMiddleware::class, \App\Http\Middleware\SetAdminLocale::class, 'auth:web'])
    ->group(function () {
        Route::get('/setup', [TwoFactorController::class, 'showSetup'])->name('admin.2fa.setup');
        Route::post('/setup', [TwoFactorController::class, 'storeSetup'])->name('admin.2fa.setup.store');
        Route::get('/challenge', [TwoFactorController::class, 'showChallenge'])->name('admin.2fa.challenge');
        Route::post('/challenge', [TwoFactorController::class, 'verifyChallenge'])->name('admin.2fa.challenge.verify');
    });

Route::get('/tg-app', [\App\Http\Controllers\Web\TelegramMiniAppPageController::class, 'index'])
    ->name('telegram.miniapp');

Route::get('/fk-verify/{filename}', [VerificationController::class, 'serve'])
    ->where('filename', '[A-Za-z0-9._-]+\.(html|txt)')
    ->name('verification.prefixed');

Route::get('/{filename}', [VerificationController::class, 'serve'])
    ->where('filename', '[A-Za-z0-9._-]+\.(html|txt)')
    ->name('verification.root');
