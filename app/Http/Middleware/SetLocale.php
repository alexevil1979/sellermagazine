<?php

namespace App\Http\Middleware;

use App\Services\Settings\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SetLocale
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $locales = config('store.locales', []);
        $requested = (string) $request->route('locale', config('store.default_locale', 'en'));

        if (! array_key_exists($requested, $locales)) {
            $requested = config('store.default_locale', 'en');
        }

        App::setLocale($requested);
        URL::defaults(['locale' => $requested]);
        $request->session()->put('locale', $requested);

        $localeConfig = $locales[$requested];

        $brandName = config('store.brand_name', 'VaultKey Digital');
        $supportEmail = config('store.support_email', 'support@vaultkey.store');
        $supportTelegram = config('store.support_telegram', '@vaultkey_support');
        $gaId = '';
        $gscVerification = '';
        $yandexVerification = '';
        $yandexMetrikaId = '';
        $fkVerificationMeta = '';

        try {
            $brandName = (string) $this->settings->get('store.brand_name', $brandName);
            $supportEmail = (string) $this->settings->get('store.support_email', $supportEmail);
            $supportTelegram = (string) $this->settings->get('store.support_telegram', $supportTelegram);
            $gaId = (string) $this->settings->get('seo.google_analytics_id', '');
            $gscVerification = (string) $this->settings->get('seo.google_site_verification', '');
            $yandexVerification = trim((string) $this->settings->get('seo.yandex_verification', ''));
            $yandexMetrikaId = preg_replace('/\D+/', '', (string) $this->settings->get('seo.yandex_metrika_id', '')) ?? '';
            $fkVerificationMeta = (string) $this->settings->get('payments.verification_meta', '');
        } catch (Throwable) {
            // Fall back to config defaults if settings table is unavailable.
        }

        View::share([
            'currentLocale' => $requested,
            'localeConfig' => $localeConfig,
            'allLocales' => $locales,
            'isRtl' => ($localeConfig['dir'] ?? 'ltr') === 'rtl',
            'brandName' => $brandName,
            'supportEmail' => $supportEmail,
            'supportTelegram' => $supportTelegram,
            'gaId' => $gaId,
            'gscVerification' => $gscVerification,
            'yandexVerification' => $yandexVerification,
            'yandexMetrikaId' => $yandexMetrikaId,
            'fkVerificationMeta' => $fkVerificationMeta,
        ]);

        return $next($request);
    }
}
