@extends('layouts.store')

@section('title', $seoTitle)
@section('meta_description', $seoDescription)
@section('og_type', 'product')
@if($product->displayImageUrl())
@section('og_image', $product->displayImageUrl())
@endif

@push('schema')
<script type="application/ld+json">@json($schemaProduct, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@if(isset($breadcrumbSchema))
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('store.home', ['locale' => $currentLocale]) }}">{{ __('store.nav.home') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}">{{ __('store.nav.catalog') }}</a></li>
        @if($product->category)
            <li class="breadcrumb-item">
                <a href="{{ route('store.category', ['locale' => $currentLocale, 'categorySlug' => $product->category->slug]) }}">
                    {{ $product->category->t('name') }}
                </a>
            </li>
            <li class="breadcrumb-item">
                <a href="{{ route('store.category.region', ['locale' => $currentLocale, 'categorySlug' => $product->category->slug, 'region' => strtolower($product->region)]) }}">
                    {{ $product->region }}
                </a>
            </li>
        @endif
        <li class="breadcrumb-item active" aria-current="page">{{ $fullTitle }}</li>
    </ol>
</nav>

<div class="row g-4 mb-5">
    <div class="col-lg-7">
        <div class="vk-card vk-card-spatial p-4 h-100" data-tilt>
            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-4 mb-4">
                @if($product->displayImageUrl())
                    <img src="{{ $product->displayImageUrl() }}"
                         alt="{{ $fullTitle }}"
                         width="180"
                         height="180"
                         fetchpriority="high"
                         class="vk-product-hero-img"
                         data-fallback-logo="{{ $product->category?->logo_url ?? '' }}"
                         data-fallback-icon="{{ $product->category?->icon ?: 'bi-controller' }}">
                @endif
                <div class="vk-flex-min-0">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge vk-badge-region">{{ __('store.product.region') }}: {{ $product->region }}</span>
                        @if($product->denomination)
                            <span class="badge text-bg-dark border border-secondary vk-mono">{{ $product->denomination }}</span>
                        @endif
                        <span class="badge text-bg-dark border border-secondary vk-mono">{{ __('store.product.sku') }}: {{ $product->sku }}</span>
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ $fullTitle }}</h1>

                    <div class="d-flex flex-wrap gap-2 small vk-mono text-info">
                        <span class="badge text-bg-dark border border-info border-opacity-25 text-info fw-normal"><i class="bi bi-lock-fill me-1"></i>{{ __('store.vault2027.vault_telemetry_encrypted') }}</span>
                        <span class="badge text-bg-dark border border-info border-opacity-25 text-info fw-normal"><i class="bi bi-shield-check me-1"></i>{{ __('store.vault2027.vault_telemetry_region') }}</span>
                    </div>
                </div>
            </div>

            <p class="vk-text-muted mb-4">{{ $product->t('description') }}</p>

            @if($product->t('region_restrictions'))
                <div class="alert alert-warning bg-warning bg-opacity-10 border-warning border-opacity-25 text-warning-emphasis mb-4">
                    <h2 class="h6 fw-bold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('store.product.region_restrictions') }}</h2>
                    <div class="small">{{ $product->t('region_restrictions') }}</div>
                </div>
            @endif

            @if($product->t('activation_instructions'))
                <div class="vk-card p-3 border-info border-opacity-25 mb-4">
                    <h2 class="h6 fw-bold text-info mb-2"><i class="bi bi-journal-check me-1"></i>{{ __('store.product.activation_instructions') }}</h2>
                    <div class="small vk-text-muted">{{ $product->t('activation_instructions') }}</div>
                </div>
            @endif

            @if($product->category && isset($brandRegions) && $brandRegions->count() > 1)
                <div class="vk-security-node mb-3">
                    <div class="small fw-bold mb-2">{{ $product->category->t('name') }} — {{ __('store.product.region') }}:</div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($brandRegions->take(14) as $br)
                            <a href="{{ route('store.category.region', ['locale' => $currentLocale, 'categorySlug' => $product->category->slug, 'region' => strtolower($br)]) }}"
                               class="badge text-decoration-none {{ $br === $product->region ? 'vk-btn-primary' : 'vk-badge-region' }}">
                                {{ $br }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(isset($relatedGuide) && $relatedGuide)
                <div class="vk-security-node d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small">
                        <i class="bi bi-book text-info me-1"></i>
                        <strong>{{ __('store.nav.guides') }}:</strong> {{ $relatedGuide['title'] }}
                    </div>
                    <a href="{{ route('store.guides.show', ['locale' => $currentLocale, 'slug' => $relatedGuide['slug']]) }}"
                       class="btn btn-sm vk-btn-glass">
                        &rarr;
                    </a>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="vk-card p-4 sticky-lg-top" style="top: 84px;">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <span class="vk-price display-6">${{ number_format((float) $product->price_usd, 2) }} <small class="fs-5 vk-text-muted">USD</small></span>
                @if($product->isInStock())
                    <span class="badge vk-badge-stock px-3 py-2">
                        <span class="vk-pulse-dot me-1"></span>
                        @if($product->delivery_mode === \App\Enums\DeliveryMode::FkWalletApi)
                            {{ __('store.product.in_stock_api') }}
                        @elseif($product->delivery_mode === \App\Enums\DeliveryMode::Manual)
                            {{ __('store.product.in_stock_manual') }}
                        @else
                            {{ __('store.product.in_stock', ['count' => $product->availableStockCount()]) }}
                        @endif
                    </span>
                @else
                    <span class="badge vk-badge-out px-3 py-2">{{ __('store.product.out_of_stock') }}</span>
                @endif
            </div>

            <div id="vk-product-region-check"
                 class="alert py-2 px-3 small mb-3 d-none"
                 data-product-region="{{ $product->region }}"
                 data-match-label="{{ __('store.vault2027.region_best_match') }}">
            </div>

            <ul class="list-unstyled small d-grid gap-2 mb-4 vk-text-muted vk-security-node">
                <li class="d-flex justify-content-between">
                    <strong>{{ __('store.product.delivery_mode') }}:</strong>
                    <span class="text-info">
                        @if($product->delivery_mode === \App\Enums\DeliveryMode::FkWalletApi)
                            {{ __('store.product.mode_api') }}
                        @elseif($product->delivery_mode === \App\Enums\DeliveryMode::Auto)
                            {{ __('store.product.mode_auto') }}
                        @else
                            {{ __('store.product.mode_manual') }}
                        @endif
                    </span>
                </li>
                <li class="d-flex justify-content-between">
                    <strong>{{ __('store.product.region') }}:</strong>
                    <span class="vk-mono text-light">{{ $product->region }}</span>
                </li>
                <li class="d-flex justify-content-between">
                    <strong>{{ __('store.product.sku') }}:</strong>
                    <span class="vk-mono text-light">{{ $product->sku }}</span>
                </li>
            </ul>

            @if($product->isInStock())
                <a href="{{ route('store.checkout', ['locale' => $currentLocale, 'slug' => $product->slug]) }}"
                   class="btn vk-btn-primary btn-lg w-100 mb-3">
                    <i class="bi bi-bag-check me-2"></i>{{ __('store.product.buy_now') }}
                </a>
            @else
                <button type="button" class="btn btn-secondary btn-lg w-100 mb-3" disabled>
                    {{ __('store.product.unavailable') }}
                </button>
            @endif

            <div class="d-flex flex-wrap gap-2 mb-3 small">
                <a href="{{ route('store.security', ['locale' => $currentLocale]) }}" class="link-info text-decoration-none">
                    <i class="bi bi-shield-lock me-1"></i>{{ __('store.nav.security') }}
                </a>
                <span class="vk-text-muted">•</span>
                <a href="{{ route('store.refunds', ['locale' => $currentLocale]) }}" class="link-info text-decoration-none">
                    {{ __('store.legal.refunds_title') }}
                </a>
            </div>

            <p class="small vk-text-muted mb-0"><i class="bi bi-info-circle me-1 text-info"></i>{{ __('store.product.reseller_notice') }}</p>
        </div>
    </div>
</div>

@if(isset($sameRegionProducts) && $sameRegionProducts->isNotEmpty())
    <section class="mb-5 vk-reveal">
        <h2 class="h4 fw-bold mb-3">{{ $product->category?->t('name') }} ({{ $product->region }})</h2>
        <div class="row g-3">
            @foreach($sameRegionProducts->take(4) as $sibling)
                @include('store.partials._product_card', ['product' => $sibling])
            @endforeach
        </div>
    </section>
@endif

@if($relatedProducts->isNotEmpty())
    <section class="vk-reveal">
        <h2 class="h4 fw-bold mb-3">{{ __('store.product.related_products') }}</h2>
        <div class="row g-3">
            @foreach($relatedProducts as $related)
                @include('store.partials._product_card', ['product' => $related])
            @endforeach
        </div>
    </section>
@endif
@endsection
