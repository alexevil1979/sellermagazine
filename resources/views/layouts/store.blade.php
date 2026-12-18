<!DOCTYPE html>
<html lang="{{ $localeConfig['html_lang'] ?? 'en' }}" dir="{{ $localeConfig['dir'] ?? 'ltr' }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $brandName)</title>
    <meta name="description" content="@yield('meta_description', __('store.hero.subtitle'))">
    @if(!empty($gscVerification))
        <meta name="google-site-verification" content="{{ $gscVerification }}">
    @endif
    @if(!empty($fkVerificationMeta))
        <meta name="freekassa-verification" content="{{ $fkVerificationMeta }}">
    @endif

    <link rel="canonical" href="{{ url()->current() }}">
    @foreach($allLocales as $code => $loc)
        @php
            $segments = request()->segments();
            if (count($segments) > 0 && array_key_exists($segments[0], $allLocales)) {
                $segments[0] = $code;
            } else {
                array_unshift($segments, $code);
            }
            $altUrl = url('/' . implode('/', $segments));
        @endphp
        <link rel="alternate" hreflang="{{ $loc['hreflang'] }}" href="{{ $altUrl }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ url('/en') }}">

    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', $brandName)">
    <meta property="og:description" content="@yield('meta_description', __('store.hero.subtitle'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $brandName }}">

    @if($isRtl)
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/store.css') }}">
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
</head>
<body class="vk-body">
<nav class="navbar navbar-expand-lg vk-navbar sticky-top py-2">
    <div class="container">
        <a class="navbar-brand vk-brand fs-4" href="{{ route('store.home', ['locale' => $currentLocale]) }}">
            <i class="bi bi-shield-shaded me-1"></i>{{ $brandName }}
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#vkNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="vkNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('store.home', ['locale' => $currentLocale]) }}">{{ __('store.nav.home') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('store.catalog', ['locale' => $currentLocale]) }}">{{ __('store.nav.catalog') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('store.how-to-buy', ['locale' => $currentLocale]) }}">{{ __('store.nav.how_to_buy') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('store.order-lookup', ['locale' => $currentLocale]) }}">{{ __('store.nav.order_lookup') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('store.faq', ['locale' => $currentLocale]) }}">{{ __('store.nav.faq') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('store.contacts', ['locale' => $currentLocale]) }}">{{ __('store.nav.contacts') }}</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <select id="vk-language-switcher"
                        aria-label="{{ __('store.nav.language') }}"
                        data-locales="{{ implode(',', array_keys($allLocales)) }}"
                        class="form-select form-select-sm vk-lang-select w-auto">
                    @foreach($allLocales as $code => $loc)
                        <option value="{{ $code }}" @selected($code === $currentLocale)>{{ $loc['label'] }}</option>
                    @endforeach
                </select>

                @auth('customer')
                    <a href="{{ route('store.account', ['locale' => $currentLocale]) }}" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-person-circle me-1"></i>{{ __('store.nav.account') }}
                    </a>
                    <form method="POST" action="{{ route('store.logout', ['locale' => $currentLocale]) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('store.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('store.login', ['locale' => $currentLocale]) }}" class="btn btn-sm btn-outline-light">
                        {{ __('store.nav.login') }}
                    </a>
                    <a href="{{ route('store.register', ['locale' => $currentLocale]) }}" class="btn btn-sm vk-btn-primary">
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
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="vk-brand fs-5 mb-2">{{ $brandName }}</div>
                <p class="small vk-text-muted mb-2">{{ __('store.footer.disclaimer') }}</p>
                <span class="badge text-bg-dark border border-secondary">USD ($)</span>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-uppercase small fw-bold mb-3">{{ __('store.footer.navigation') }}</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a class="link-light text-decoration-none" href="{{ route('store.catalog', ['locale' => $currentLocale]) }}">{{ __('store.nav.catalog') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.how-to-buy', ['locale' => $currentLocale]) }}">{{ __('store.nav.how_to_buy') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.order-lookup', ['locale' => $currentLocale]) }}">{{ __('store.nav.order_lookup') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.faq', ['locale' => $currentLocale]) }}">{{ __('store.nav.faq') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-uppercase small fw-bold mb-3">{{ __('store.footer.legal') }}</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a class="link-light text-decoration-none" href="{{ route('store.privacy', ['locale' => $currentLocale]) }}">{{ __('store.legal.privacy_title') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.terms', ['locale' => $currentLocale]) }}">{{ __('store.legal.terms_title') }}</a></li>
                    <li><a class="link-light text-decoration-none" href="{{ route('store.refunds', ['locale' => $currentLocale]) }}">{{ __('store.legal.refunds_title') }}</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="text-uppercase small fw-bold mb-3">{{ __('store.footer.support') }}</h6>
                <ul class="list-unstyled small vk-text-muted d-grid gap-2">
                    <li><i class="bi bi-envelope me-1"></i> {{ $supportEmail }}</li>
                    <li><i class="bi bi-telegram me-1"></i> {{ $supportTelegram }}</li>
                    <li><a class="link-info text-decoration-none" href="{{ route('store.contacts', ['locale' => $currentLocale]) }}">{{ __('store.sections.contact_support') }}</a></li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="small vk-text-muted d-flex justify-content-between flex-wrap gap-2">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. {{ __('store.footer.rights') }}</span>
            <span>6 Languages • USD</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/store.js') }}"></script>
@stack('scripts')
</body>
</html>
