@extends('layouts.store')

@section('title', __('store.nav.guides') . ' — ' . $brandName)
@section('meta_description', __('store.guides_page.subtitle'))

@push('schema')
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('store.home', ['locale' => $currentLocale]) }}">{{ __('store.nav.home') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ __('store.nav.guides') }}</li>
    </ol>
</nav>

<div class="mb-4">
    <span class="vk-status-pill mb-2"><span class="vk-pulse-dot"></span>{{ __('store.guides_page.badge') }}</span>
    <h1 class="h2 fw-bold mb-1">{{ __('store.nav.guides') }}</h1>
    <p class="vk-text-muted mb-0">
        {{ __('store.guides_page.subtitle') }}
    </p>
</div>

<div class="row g-3">
    @foreach($guides as $guide)
        <div class="col-md-6 col-lg-4">
            <article class="vk-card vk-card-hover p-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge vk-badge-region">{{ $guide['badge'] }}</span>
                    <span class="small vk-text-muted vk-mono">{{ __('store.guides_page.min_read', ['minutes' => $guide['read_minutes']]) }}</span>
                </div>
                <h2 class="h5 fw-bold mb-2">
                    <a class="link-light text-decoration-none stretched-link"
                       href="{{ route('store.guides.show', ['locale' => $currentLocale, 'slug' => $guide['slug']]) }}">
                        {{ $guide['title'] }}
                    </a>
                </h2>
                <p class="small vk-text-muted mb-3">{{ $guide['excerpt'] }}</p>
                <div class="mt-auto small text-info vk-mono">{{ $guide['updated_at'] }}</div>
            </article>
        </div>
    @endforeach
</div>
@endsection
