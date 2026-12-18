@extends('layouts.store')

@section('title', __('store.nav.security') . ' — ' . $brandName)
@section('meta_description', __('store.vault2027.trust_center_subtitle'))

@push('schema')
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('store.home', ['locale' => $currentLocale]) }}">{{ __('store.nav.home') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ __('store.nav.security') }}</li>
    </ol>
</nav>

<div class="vk-card vk-trust-vault p-4 p-lg-5 mb-4">
    <span class="vk-status-pill mb-3"><span class="vk-pulse-dot"></span>ZERO-TRUST WHITEPAPER</span>
    <h1 class="h2 fw-bold mb-2">{{ __('store.vault2027.trust_center_title') }}</h1>
    <p class="vk-text-muted mb-4">{{ __('store.vault2027.trust_center_subtitle') }}</p>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="vk-security-node h-100">
                <h2 class="h6 fw-bold text-info vk-mono mb-2">01 // AES-256 ENCRYPTED VAULT</h2>
                <p class="small vk-text-muted mb-0">
                    {{ $currentLocale === 'ru'
                        ? 'Каждый цифровой код шифруется AES-256 до записи в MySQL и защищается от повторного добавления HMAC-SHA256 хэшем. Незашифрованные коды не попадают в логи, публичный API или статистику.'
                        : 'Every digital code is AES-256 encrypted before persistence and deduplicated via HMAC-SHA256. Plaintext keys are never exposed in logs, public APIs, or telemetry.' }}
                </p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="vk-security-node h-100">
                <h2 class="h6 fw-bold text-info vk-mono mb-2">02 // CRYPTOGRAPHIC PAYMENT VERIFICATION</h2>
                <p class="small vk-text-muted mb-0">
                    {{ $currentLocale === 'ru'
                        ? 'Оплата подтверждается исключительно серверным webhook с проверкой криптографической подписи и IP-белого списка FKWallet.io. Клиентские редиректы не меняют статус заказа.'
                        : 'Payments finalize exclusively via server-to-server FKWallet.io signature verification and gateway IP checks. Client browser redirects never confirm payment.' }}
                </p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="vk-security-node h-100">
                <h2 class="h6 fw-bold text-info vk-mono mb-2">03 // ZERO SHARED ACCOUNTS</h2>
                <p class="small vk-text-muted mb-0">
                    {{ $currentLocale === 'ru'
                        ? 'Мы продаём только официальные коды активации и прямые пополнения для вашего личного аккаунта. Логины и пароли от ваших аккаунтов никогда не запрашиваются.'
                        : 'We distribute official redeemable vouchers and direct top-ups exclusively for your own personal account. Account passwords are never requested.' }}
                </p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="vk-security-node h-100">
                <h2 class="h6 fw-bold text-info vk-mono mb-2">04 // 2FA STAFF ACCESS & AUDIT TRAIL</h2>
                <p class="small vk-text-muted mb-0">
                    {{ $currentLocale === 'ru'
                        ? 'Доступ к CRM защищён обязательной двухфакторной аутентификацией (TOTP) и ролевой моделью RBAC, а каждый просмотр кода и смена статуса фиксируются в журнале аудита.'
                        : 'Staff CRM operations require mandatory TOTP two-factor authentication and RBAC policies, with every reveal and status transition logged immutably.' }}
                </p>
            </div>
        </div>
    </div>
</div>

<a href="{{ route('store.refunds', ['locale' => $currentLocale]) }}" class="btn vk-btn-glass me-2">
    {{ __('store.legal.refunds_title') }}
</a>
<a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary">
    {{ __('store.hero.browse_catalog') }}
</a>
@endsection
