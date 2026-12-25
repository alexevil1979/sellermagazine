<!DOCTYPE html>
<html lang="{{ $localeConfig['html_lang'] ?? 'en' }}" dir="{{ $localeConfig['dir'] ?? 'ltr' }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $brandName)</title>
    <meta name="description" content="@yield('meta_description', __('store.hero.subtitle'))">
    @hasSection('robots_meta')
        <meta name="robots" content="@yield('robots_meta')">
    @endif
    @if(!empty($gscVerification))
        <meta name="google-site-verification" content="{{ $gscVerification }}">
    @endif
    @if(!empty($yandexVerification))
        <meta name="yandex-verification" content="{{ $yandexVerification }}">
    @endif
    @if(!empty($fkVerificationMeta))
        <meta name="freekassa-verification" content="{{ $fkVerificationMeta }}">
    @endif

    <link rel="canonical" href="@yield('canonical', url()->current())">
    @php
        $altUrls = [];
        $hreflangSuffix = trim((string) $__env->yieldContent('hreflang_query', ''));
    @endphp
    @foreach($allLocales as $code => $loc)
        @php
            $segments = request()->segments();
            if (count($segments) > 0 && array_key_exists($segments[0], $allLocales)) {
                $segments[0] = $code;
            } else {
                array_unshift($segments, $code);
            }
            $altUrl = url('/' . implode('/', $segments)) . $hreflangSuffix;
            $altUrls[$code] = $altUrl;
        @endphp
        <link rel="alternate" hreflang="{{ $loc['hreflang'] }}" href="{{ $altUrl }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $altUrls['en'] ?? (url('/en') . $hreflangSuffix) }}">

    <meta name="theme-color" content="#050508">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', $brandName)">
    <meta property="og:description" content="@yield('meta_description', __('store.hero.subtitle'))">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:site_name" content="{{ $brandName }}">
    @php
        $ogImageUrl = asset('og-image.png') . '?v=' . filemtime(public_path('og-image.png'));
    @endphp
    <meta property="og:image" content="@yield('og_image', $ogImageUrl)">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="@yield('og_image', $ogImageUrl)">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap">

    @if($isRtl)
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/store.css') }}?v={{ filemtime(public_path('assets/css/store.css')) }}">
    @php
        $orgSchema = app(\App\Services\Seo\SeoService::class)->organizationSchema($brandName, $supportEmail, $supportTelegram);
    @endphp
    <script type="application/ld+json">@json($orgSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
    @stack('schema')

    @if(!empty($gaId))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $gaId }}');
        </script>
    @endif
    @if(!empty($yandexMetrikaId))
        <script>
            (function(m,e,t,r,i,k,a){
                m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
                m[i].l=1*new Date();
                for (var j = 0; j < document.scripts.length; j++) { if (document.scripts[j].src === r) { return; } }
                k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a);
            })(window, document, 'script', 'https://mc.yandex.ru/metrika/tag.js', 'ym');
            ym({{ $yandexMetrikaId }}, 'init', {
                clickmap: true,
                trackLinks: true,
                accurateTrackBounce: true,
                webvisor: true,
                ecommerce: 'dataLayer'
            });
        </script>
    @endif
</head>
<body class="vk-body"
      data-locale="{{ $currentLocale }}"
      data-catalog-api="{{ route('api.v1.catalog') }}"
      data-product-base="{{ url('/' . $currentLocale . '/product') }}"
      data-region-match-label="{{ __('store.vault2027.region_best_match') }}">
@if(!empty($yandexMetrikaId))
    <noscript><div><img src="https://mc.yandex.ru/watch/{{ $yandexMetrikaId }}" style="position:absolute; left:-9999px;" alt=""></div></noscript>
@endif

<canvas id="vk-particle-canvas" aria-hidden="true"></canvas>
<div class="vk-ambient-orbs" aria-hidden="true"></div>
<div class="vk-noise-layer" aria-hidden="true"></div>

<nav class="navbar navbar-expand-lg vk-navbar sticky-top py-2">
    <div class="container-xl">
        <a class="navbar-brand d-inline-flex align-items-center gap-2 text-nowrap me-3" href="{{ route('store.home', ['locale' => $currentLocale]) }}">
            <span class="vk-brand-icon"><i class="bi bi-shield-lock-fill"></i></span>
            <span class="vk-brand fs-5 fs-xl-4">{{ $brandName }}</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#vkNavbar" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="vkNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-0">
                <li class="nav-item">
                    <a class="nav-link text-nowrap" href="{{ route('store.home', ['locale' => $currentLocale]) }}">{{ __('store.nav.home') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-nowrap" href="{{ route('store.catalog', ['locale' => $currentLocale]) }}">{{ __('store.nav.catalog') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-nowrap" href="{{ route('store.guides', ['locale' => $currentLocale]) }}">{{ __('store.nav.guides') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-nowrap" href="{{ route('store.how-to-buy', ['locale' => $currentLocale]) }}">{{ __('store.nav.how_to_buy') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-nowrap" href="{{ route('store.order-lookup', ['locale' => $currentLocale]) }}">{{ __('store.nav.order_lookup') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-nowrap" href="{{ route('store.faq', ['locale' => $currentLocale]) }}">{{ __('store.nav.faq') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-nowrap" href="{{ route('store.contacts', ['locale' => $currentLocale]) }}">{{ __('store.nav.contacts') }}</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2 flex-wrap flex-lg-nowrap">
                <button type="button"
                        class="vk-cmd-trigger text-nowrap"
                        data-bs-toggle="modal"
                        data-bs-target="#vkCommandSearchModal"
                        aria-label="{{ __('store.vault2027.search_hint') }}">
                    <i class="bi bi-search text-info"></i>
                    <span class="d-none d-xxl-inline">{{ __('store.vault2027.search_hint') }}</span>
                    <span class="vk-kbd d-none d-md-inline">Ctrl+K</span>
                </button>

                <select id="vk-language-switcher"
                        aria-label="{{ __('store.nav.language') }}"
                        data-locales="{{ implode(',', array_keys($allLocales)) }}"
                        class="form-select form-select-sm vk-lang-select w-auto">
                    @foreach($allLocales as $code => $loc)
                        <option value="{{ $code }}" @selected($code === $currentLocale)>{{ $loc['label'] }}</option>
                    @endforeach
                </select>

                @auth('customer')
                    <a href="{{ route('store.account', ['locale' => $currentLocale]) }}" class="btn btn-sm vk-btn-glass text-nowrap">
                        <i class="bi bi-person-circle me-1 text-info"></i>{{ __('store.nav.account') }}
                    </a>
                    <form method="POST" action="{{ route('store.logout', ['locale' => $currentLocale]) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('store.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('store.login', ['locale' => $currentLocale]) }}" class="btn btn-sm vk-btn-glass text-nowrap">
                        {{ __('store.nav.login') }}
                    </a>
                    <a href="{{ route('store.register', ['locale' => $currentLocale]) }}" class="btn btn-sm vk-btn-primary text-nowrap">
                        {{ __('store.nav.register') }}
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main class="py-4 py-lg-5 flex-grow-1">
    <div class="container">
        @if(session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @yield('content')
    </div>
</main>

<footer class="vk-footer py-5 mt-5">
    <div class="container">
        @php
            $footerCategoriesQuery = fn () => \App\Models\Category::query()
                ->active()
                ->whereHas('products', fn ($q) => $q->where('is_active', true))
                ->orderBy('sort_order')
                ->limit(8)
                ->get();
            $footerPopularCategories = app()->runningUnitTests()
                ? $footerCategoriesQuery()
                : \Illuminate\Support\Facades\Cache::remember('store:footer:popular_categories:v1', 600, $footerCategoriesQuery);
        @endphp
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-inline-flex align-items-center gap-2 mb-2">
                    <span class="vk-brand-icon"><i class="bi bi-shield-lock-fill"></i></span>
                    <span class="vk-brand fs-5">{{ $brandName }}</span>
                </div>
                <p class="small vk-text-muted mb-3">{{ __('store.footer.disclaimer') }}</p>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="vk-status-pill">
                        <span class="vk-pulse-dot"></span>
                        {{ __('store.vault2027.status_live') }}
                    </span>
                    <span class="badge text-bg-dark border border-secondary vk-mono">USD ($)</span>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-uppercase small fw-bold mb-3 vk-mono text-info">{{ __('store.footer.navigation') }}</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a class="link-light text-decoration-none" href="{{ route('store.catalog', ['locale' => $currentLocale]) }}">{{ __('store.nav.catalog') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.guides', ['locale' => $currentLocale]) }}">{{ __('store.nav.guides') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.how-to-buy', ['locale' => $currentLocale]) }}">{{ __('store.nav.how_to_buy') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.order-lookup', ['locale' => $currentLocale]) }}">{{ __('store.nav.order_lookup') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.faq', ['locale' => $currentLocale]) }}">{{ __('store.nav.faq') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-uppercase small fw-bold mb-3 vk-mono text-info">{{ __('store.footer.legal') }}</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a class="link-light text-decoration-none" href="{{ route('store.about', ['locale' => $currentLocale]) }}">{{ __('store.nav.about') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.security', ['locale' => $currentLocale]) }}">{{ __('store.nav.security') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.privacy', ['locale' => $currentLocale]) }}">{{ __('store.legal.privacy_title') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.terms', ['locale' => $currentLocale]) }}">{{ __('store.legal.terms_title') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.refunds', ['locale' => $currentLocale]) }}">{{ __('store.legal.refunds_title') }}</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="text-uppercase small fw-bold mb-3 vk-mono text-info">{{ __('store.footer.support') }}</h6>
                <ul class="list-unstyled small vk-text-muted d-grid gap-2">
                    <li><i class="bi bi-envelope me-1 text-info"></i> <a href="mailto:{{ $supportEmail }}" class="link-light text-decoration-none">{{ $supportEmail }}</a></li>
                    <li><i class="bi bi-telegram me-1 text-info"></i> <a href="https://t.me/{{ ltrim($supportTelegram, '@') }}" target="_blank" rel="noopener" class="link-light text-decoration-none">{{ $supportTelegram }}</a></li>
                    <li><a class="link-info text-decoration-none fw-semibold" href="{{ route('store.contacts', ['locale' => $currentLocale]) }}">{{ __('store.sections.contact_support') }} &rarr;</a></li>
                </ul>
            </div>
        </div>
        @if($footerPopularCategories->isNotEmpty())
            <div class="pt-4 mt-4 border-top border-secondary border-opacity-25">
                <div class="small text-uppercase fw-bold vk-mono text-info mb-2">{{ __('store.footer.popular_categories') }}</div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($footerPopularCategories as $fCat)
                        <a href="{{ route('store.category', ['locale' => $currentLocale, 'categorySlug' => $fCat->slug]) }}"
                           class="badge vk-badge-region text-decoration-none px-2 py-1">
                            {{ $fCat->t('name') }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        <hr class="border-secondary border-opacity-25 my-4">
        <div class="small vk-text-muted d-flex justify-content-between flex-wrap gap-2">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. {{ __('store.footer.rights') }}</span>
            <span class="vk-mono">{{ __('store.footer.tech_badges') }}</span>
        </div>
    </div>
</footer>

{{-- Predictive Command Search Modal --}}
<div class="modal fade vk-cmd-modal" id="vkCommandSearchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content p-3">
            <div class="d-flex align-items-center gap-2 border-bottom border-secondary border-opacity-25 pb-2 mb-3">
                <i class="bi bi-terminal text-info fs-5"></i>
                <input type="text"
                       id="vk-cmd-search-input"
                       class="form-control border-0 bg-transparent shadow-none"
                       placeholder="{{ __('store.vault2027.search_placeholder') }}"
                       autocomplete="off">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div id="vk-cmd-search-results" class="d-grid gap-1" style="max-height: 360px; overflow-y: auto;">
                <div class="small vk-text-muted px-2 py-3 text-center">{{ __('store.vault2027.search_hint') }}</div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/store.js') }}?v={{ filemtime(public_path('assets/js/store.js')) }}"></script>
@stack('scripts')
</body>
</html>
