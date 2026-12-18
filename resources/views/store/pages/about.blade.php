@extends('layouts.store')

@section('title', __('store.nav.about') . ' — ' . $brandName)
@section('meta_description', __('store.hero.subtitle'))

@push('schema')
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('store.home', ['locale' => $currentLocale]) }}">{{ __('store.nav.home') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ __('store.nav.about') }}</li>
    </ol>
</nav>

<div class="vk-card p-4 p-lg-5 mb-4">
    <span class="vk-status-pill mb-3"><span class="vk-pulse-dot"></span>{{ __('store.vault2027.status_live') }}</span>
    <h1 class="h2 fw-bold mb-3">{{ $brandName }} — {{ __('store.nav.about') }}</h1>
    <p class="lead vk-text-muted mb-4">
        {{ $currentLocale === 'ru'
            ? $brandName . ' — независимая международная платформа цифровой дистрибуции игровых ключей, карт пополнения и туристических eSIM с прозрачными ценами в USD и мгновенной выдачей.'
            : $brandName . ' is an independent international digital distribution platform for official redeemable game keys, gift cards, and travel eSIM plans priced transparently in USD.' }}
    </p>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="vk-security-node text-center">
                <div class="fs-3 fw-bold vk-price vk-mono">{{ number_format((int) $stats['products']) }}</div>
                <div class="small vk-text-muted">{{ __('store.nav.catalog') }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="vk-security-node text-center">
                <div class="fs-3 fw-bold text-light vk-mono">{{ $stats['categories'] }}</div>
                <div class="small vk-text-muted">{{ __('store.sections.categories_title') }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="vk-security-node text-center">
                <div class="fs-3 fw-bold text-info vk-mono">{{ $stats['regions'] }}+</div>
                <div class="small vk-text-muted">{{ __('store.product.region') }}</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @foreach(__('store.advantages') as $adv)
            <div class="col-md-6">
                <div class="vk-security-node h-100">
                    <h2 class="h6 fw-bold text-info mb-1"><i class="bi {{ $adv['icon'] }} me-2"></i>{{ $adv['title'] }}</h2>
                    <p class="small vk-text-muted mb-0">{{ $adv['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="d-flex flex-wrap gap-3">
    <a href="{{ route('store.security', ['locale' => $currentLocale]) }}" class="btn vk-btn-glass">
        <i class="bi bi-shield-check me-2 text-info"></i>{{ __('store.nav.security') }}
    </a>
    <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary">
        {{ __('store.hero.browse_catalog') }}
    </a>
</div>
@endsection
