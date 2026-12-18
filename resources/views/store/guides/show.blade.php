@extends('layouts.store')

@section('title', $guide['title'] . ' — ' . $brandName)
@section('meta_description', $guide['meta_description'])

@push('schema')
<script type="application/ld+json">@json($articleSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@if(!empty($faqSchema['mainEntity']))
<script type="application/ld+json">@json($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('store.home', ['locale' => $currentLocale]) }}">{{ __('store.nav.home') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('store.guides', ['locale' => $currentLocale]) }}">{{ __('store.nav.guides') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $guide['title'] }}</li>
    </ol>
</nav>

<article class="vk-card p-4 p-lg-5 mb-5">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="badge vk-badge-region">{{ $guide['badge'] }}</span>
        <span class="small vk-text-muted vk-mono">{{ $guide['updated_at'] }} • {{ __('store.guides_page.min_read', ['minutes' => $guide['read_minutes']]) }}</span>
    </div>

    <h1 class="h2 fw-bold mb-3">{{ $guide['title'] }}</h1>
    <p class="lead vk-text-muted mb-4">{{ $guide['excerpt'] }}</p>

    <div class="d-grid gap-4 mb-4">
        @foreach($guide['sections'] as $sec)
            <section class="vk-security-node">
                <h2 class="h5 fw-bold text-info mb-2">{{ $sec['heading'] }}</h2>
                <p class="vk-text-muted mb-0">{{ $sec['body'] }}</p>
            </section>
        @endforeach
    </div>

    @if(!empty($guide['faqs']))
        <section class="mb-4">
            <h2 class="h4 fw-bold mb-3">{{ __('store.sections.faq_title') }}</h2>
            <div class="d-grid gap-2">
                @foreach($guide['faqs'] as $faq)
                    <div class="vk-security-node">
                        <h3 class="h6 fw-bold mb-1">{{ $faq['q'] }}</h3>
                        <p class="small vk-text-muted mb-0">{{ $faq['a'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if($matchedCategory)
        <a href="{{ route('store.category', ['locale' => $currentLocale, 'categorySlug' => $matchedCategory->slug]) }}"
           class="btn vk-btn-primary">
            <i class="bi bi-grid-fill me-2"></i>{{ $matchedCategory->t('name') }} — {{ __('store.hero.browse_catalog') }}
        </a>
    @endif
</article>

@if($recommendedProducts->isNotEmpty())
    <section class="mb-5">
        <h2 class="h4 fw-bold mb-3">{{ __('store.sections.featured_title') }}</h2>
        <div class="row g-3">
            @foreach($recommendedProducts as $product)
                @include('store.partials._product_card', ['product' => $product])
            @endforeach
        </div>
    </section>
@endif

@if(!empty($relatedGuides))
    <section>
        <h2 class="h4 fw-bold mb-3">{{ __('store.guides_page.related_title') }}</h2>
        <div class="row g-3">
            @foreach($relatedGuides as $rel)
                <div class="col-md-4">
                    <article class="vk-card vk-card-hover p-3 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge vk-badge-region">{{ $rel['badge'] }}</span>
                            <span class="small vk-text-muted vk-mono">{{ __('store.guides_page.min_read', ['minutes' => $rel['read_minutes']]) }}</span>
                        </div>
                        <h3 class="h6 fw-bold mb-2">
                            <a class="link-light text-decoration-none stretched-link"
                               href="{{ route('store.guides.show', ['locale' => $currentLocale, 'slug' => $rel['slug']]) }}">
                                {{ $rel['title'] }}
                            </a>
                        </h3>
                        <p class="small vk-text-muted mb-0">{{ $rel['excerpt'] }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
