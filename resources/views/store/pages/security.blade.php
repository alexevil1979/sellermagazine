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
    <span class="vk-status-pill mb-3"><span class="vk-pulse-dot"></span>{{ __('store.security_page.badge') }}</span>
    <h1 class="h2 fw-bold mb-2">{{ __('store.vault2027.trust_center_title') }}</h1>
    <p class="vk-text-muted mb-4">{{ __('store.vault2027.trust_center_subtitle') }}</p>

    <div class="row g-3">
        @foreach(__('store.security_page.cards') as $secCard)
            <div class="col-md-6">
                <div class="vk-security-node h-100">
                    <h2 class="h6 fw-bold text-info vk-mono mb-2">{{ $secCard['title'] }}</h2>
                    <p class="small vk-text-muted mb-0">{{ $secCard['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>

<a href="{{ route('store.refunds', ['locale' => $currentLocale]) }}" class="btn vk-btn-glass me-2">
    {{ __('store.legal.refunds_title') }}
</a>
<a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary">
    {{ __('store.hero.browse_catalog') }}
</a>
@endsection
