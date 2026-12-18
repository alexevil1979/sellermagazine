@extends('layouts.store')

@section('title', $product->t('name') . ' — ' . $brandName)
@section('meta_description', $product->t('description'))

@push('schema')
<script type="application/ld+json">@json($schemaProduct, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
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
        @endif
        <li class="breadcrumb-item active" aria-current="page">{{ $product->t('name') }}</li>
    </ol>
</nav>

<div class="row g-4 mb-5">
    <div class="col-lg-7">
        <div class="vk-card p-4 h-100">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 mb-3">
                @if($product->displayImageUrl())
                    <img src="{{ $product->displayImageUrl() }}" alt="{{ $product->t('name') }}" class="vk-product-hero-img">
                @endif
                <div>
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge vk-badge-region">{{ __('store.product.region') }}: {{ $product->region }}</span>
                        @if($product->denomination)
                            <span class="badge text-bg-dark border border-secondary">{{ $product->denomination }}</span>
                        @endif
                        <span class="badge text-bg-dark border border-secondary">{{ __('store.product.sku') }}: {{ $product->sku }}</span>
                    </div>

                    <h1 class="h2 fw-bold mb-0">{{ $product->t('name') }}</h1>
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
                <div class="vk-card p-3 border-info border-opacity-25">
                    <h2 class="h6 fw-bold text-info mb-2"><i class="bi bi-journal-check me-1"></i>{{ __('store.product.activation_instructions') }}</h2>
                    <div class="small vk-text-muted">{{ $product->t('activation_instructions') }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="vk-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="vk-price display-6">${{ number_format((float) $product->price_usd, 2) }} <small class="fs-5 vk-text-muted">USD</small></span>
                @if($product->isInStock())
                    <span class="badge vk-badge-stock px-3 py-2">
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

            <ul class="list-unstyled small d-grid gap-2 mb-4 vk-text-muted">
                <li><strong>{{ __('store.product.delivery_mode') }}:</strong>
                    @if($product->delivery_mode === \App\Enums\DeliveryMode::FkWalletApi)
                        {{ __('store.product.mode_api') }}
                    @elseif($product->delivery_mode === \App\Enums\DeliveryMode::Auto)
                        {{ __('store.product.mode_auto') }}
                    @else
                        {{ __('store.product.mode_manual') }}
                    @endif
                </li>
                <li><strong>{{ __('store.product.region') }}:</strong> {{ $product->region }}</li>
                <li><strong>{{ __('store.product.sku') }}:</strong> {{ $product->sku }}</li>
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

            <p class="small vk-text-muted mb-0"><i class="bi bi-info-circle me-1"></i>{{ __('store.product.reseller_notice') }}</p>
        </div>
    </div>
</div>

@if($relatedProducts->isNotEmpty())
    <section>
        <h2 class="h4 fw-bold mb-3">{{ __('store.product.related_products') }}</h2>
        <div class="row g-3">
            @foreach($relatedProducts as $related)
                @include('store.partials._product_card', ['product' => $related])
            @endforeach
        </div>
    </section>
@endif
@endsection
