<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#050508">
    <title>{{ $brandName }} — Digital Vault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <link rel="stylesheet" href="{{ asset('assets/telegram/miniapp.css') }}?v=1">
</head>
<body data-api-base="{{ url('/api/v1/tg') }}" data-support-handle="{{ $supportTelegram }}">
    <div class="vk-bg-glow" aria-hidden="true"></div>

    <div id="vk-app" class="vk-shell">
        <header class="vk-topbar">
            <div class="vk-brand">
                <span class="vk-brand-mark" aria-hidden="true"></span>
                <div>
                    <div class="vk-brand-name" id="vk-brand-name">{{ $brandName }}</div>
                    <div class="vk-brand-sub" id="vk-brand-sub">Digital Vault • USD</div>
                </div>
            </div>
            <button type="button" class="vk-pill-btn" id="vk-lang-btn" aria-label="Language">Lang · EN</button>
        </header>

        <main id="vk-view" class="vk-main">
            <div class="vk-loader-wrap">
                <div class="vk-spinner"></div>
            </div>
        </main>

        <nav class="vk-bottom-nav" id="vk-bottom-nav" aria-label="Primary navigation">
            <button type="button" class="vk-nav-item is-active" data-tab="home">
                <span class="vk-nav-icon">⌂</span>
                <span data-i18n="nav_home">Home</span>
            </button>
            <button type="button" class="vk-nav-item" data-tab="catalog">
                <span class="vk-nav-icon">⊞</span>
                <span data-i18n="nav_catalog">Catalog</span>
            </button>
            <button type="button" class="vk-nav-item" data-tab="cart">
                <span class="vk-nav-icon">⛨<em class="vk-badge" id="vk-cart-badge" hidden>0</em></span>
                <span data-i18n="nav_cart">Cart</span>
            </button>
            <button type="button" class="vk-nav-item" data-tab="orders">
                <span class="vk-nav-icon">▤</span>
                <span data-i18n="nav_orders">Orders</span>
            </button>
            <button type="button" class="vk-nav-item" data-tab="help">
                <span class="vk-nav-icon">?</span>
                <span data-i18n="nav_help">Help</span>
            </button>
        </nav>
    </div>

    <div id="vk-sheet-backdrop" class="vk-sheet-backdrop" hidden>
        <div id="vk-sheet" class="vk-sheet" role="dialog" aria-modal="true">
            <div class="vk-sheet-head">
                <div id="vk-sheet-title" class="vk-sheet-title"></div>
                <button type="button" id="vk-sheet-close" class="vk-icon-btn" aria-label="Close">✕</button>
            </div>
            <div id="vk-sheet-body" class="vk-sheet-body"></div>
        </div>
    </div>

    <div id="vk-toast" class="vk-toast" hidden></div>

    <script src="{{ asset('assets/telegram/miniapp.js') }}?v=2"></script>
</body>
</html>
