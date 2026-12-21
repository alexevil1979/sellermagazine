@extends('layouts.store')

@section('title', $seoTitle)
@section('meta_description', $seoDescription)
@section('canonical', $canonicalUrl)
@if(!empty($hreflangQuery))
@section('hreflang_query', $hreflangQuery)
@endif
@if(!empty($robotsMeta))
@section('robots_meta', $robotsMeta)
@endif

@push('schema')
@if(isset($collectionSchema))
<script type="application/ld+json">@json($collectionSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@if(isset($breadcrumbSchema))
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@if(!empty($faqSchema['mainEntity']))
<script type="application/ld+json">@json($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@endpush

@section('content')
@if(!empty($breadcrumbs))
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        @foreach($breadcrumbs as $idx => $crumb)
            @if($loop->last)
                <li class="breadcrumb-item active" aria-current="page">{{ $crumb['name'] }}</li>
            @else
                <li class="breadcrumb-item"><a href="{{ $crumb['url'] }}">{{ $crumb['name'] }}</a></li>
            @endif
        @endforeach
    </ol>
</nav>
@endif

<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div>
        <span class="vk-status-pill mb-2"><span class="vk-pulse-dot"></span>{{ __('store.vault2027.status_live') }}</span>
        <h1 class="h2 fw-bold mb-1">{{ $h1Title }}</h1>
        <p class="vk-text-muted mb-0">{{ $seoDescription }}</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" id="vk-catalog-region-pill" class="btn btn-sm vk-btn-glass vk-mono d-none"></button>
        <span id="vk-catalog-count-badge"
              data-template="{{ __('store.catalog.products_count', ['count' => '__COUNT__']) }}"
              class="badge text-bg-dark border border-secondary px-3 py-2 vk-mono">
            {{ __('store.catalog.products_count', ['count' => $products->total()]) }}
        </span>
    </div>
</div>

@if($activeCategory && isset($categoryRegions) && $categoryRegions->count() > 1)
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <span class="small vk-text-muted vk-mono">{{ __('store.product.region') }}:</span>
    <a href="{{ route('store.category', ['locale' => $currentLocale, 'categorySlug' => $activeCategory->slug]) }}"
       class="badge text-decoration-none {{ empty($lockedRegion) ? 'vk-btn-primary' : 'vk-badge-region' }} px-2 py-1">
        {{ __('store.catalog.all_regions') }}
    </a>
    @foreach($categoryRegions as $regLink)
        <a href="{{ route('store.category.region', ['locale' => $currentLocale, 'categorySlug' => $activeCategory->slug, 'region' => strtolower($regLink)]) }}"
           class="badge text-decoration-none {{ ($lockedRegion ?? null) === $regLink ? 'vk-btn-primary' : 'vk-badge-region' }} px-2 py-1">
            {{ $regLink }}
        </a>
    @endforeach
</div>
@endif

<div class="vk-category-rail mb-4">
    <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}"
       class="btn btn-sm flex-shrink-0 {{ !$activeCategory ? 'vk-btn-primary' : 'vk-btn-glass' }}">
        {{ __('store.catalog.all_categories') }}
    </a>
    @foreach($categories as $category)
        <a href="{{ route('store.category', ['locale' => $currentLocale, 'categorySlug' => $category->slug]) }}"
           class="btn btn-sm flex-shrink-0 d-inline-flex align-items-center gap-1 {{ $activeCategory && $activeCategory->id === $category->id ? 'vk-btn-primary' : 'vk-btn-glass' }}">
            @if($category->logo_url)
                <img src="{{ $category->logo_url }}" alt="" class="vk-cat-pill-logo" width="18" height="18" loading="lazy">
            @endif
            <span>{{ $category->t('name') }}</span>
            @if(isset($category->products_count))
                <span class="opacity-75 vk-mono">({{ $category->products_count }})</span>
            @endif
        </a>
    @endforeach
</div>

<form id="vk-catalog-filter-form"
      method="GET"
      action="{{ $activeCategory ? route('store.category', ['locale' => $currentLocale, 'categorySlug' => $activeCategory->slug]) : route('store.catalog', ['locale' => $currentLocale]) }}"
      class="vk-card p-3 mb-4">
    <div class="row g-2 align-items-center">
        <div class="col-md-4">
            <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm"
                   placeholder="{{ __('store.catalog.search_placeholder') }}">
        </div>
        <div class="col-md-2">
            <select name="region" class="form-select form-select-sm">
                <option value="">{{ __('store.catalog.all_regions') }}</option>
                @foreach($regions as $reg)
                    <option value="{{ $reg }}" @selected($filters['region'] === $reg)>{{ $reg }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="sort" class="form-select form-select-sm">
                <option value="featured" @selected($filters['sort'] === 'featured')>{{ __('store.catalog.sort_featured') }}</option>
                <option value="price_asc" @selected($filters['sort'] === 'price_asc')>{{ __('store.catalog.sort_price_asc') }}</option>
                <option value="price_desc" @selected($filters['sort'] === 'price_desc')>{{ __('store.catalog.sort_price_desc') }}</option>
                <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('store.catalog.sort_newest') }}</option>
            </select>
        </div>
        <div class="col-md-2">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="inStockOnly" @checked($filters['in_stock'])>
                <label class="form-check-label small" for="inStockOnly">{{ __('store.catalog.in_stock_only') }}</label>
            </div>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sm vk-btn-primary w-100">{{ __('store.catalog.apply_filters') }}</button>
            <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn btn-sm vk-btn-glass">{{ __('store.catalog.reset_filters') }}</a>
        </div>
    </div>
</form>

<div id="vk-catalog-grid">
    @include('store.partials._catalog_grid', ['products' => $products])
</div>

@if(!empty($categoryGuides))
    <section class="mt-5">
        <h2 class="h4 fw-bold mb-3">{{ __('store.guides_page.category_guides_title') }}</h2>
        <div class="row g-3">
            @foreach($categoryGuides as $guide)
                <div class="col-md-4">
                    <article class="vk-card vk-card-hover p-3 h-100 d-flex flex-column">
                        <span class="badge vk-badge-region align-self-start mb-2">{{ $guide['badge'] }}</span>
                        <h3 class="h6 fw-bold mb-2">
                            <a class="link-light text-decoration-none stretched-link"
                               href="{{ route('store.guides.show', ['locale' => $currentLocale, 'slug' => $guide['slug']]) }}">
                                {{ $guide['title'] }}
                            </a>
                        </h3>
                        <p class="small vk-text-muted mb-0">{{ $guide['excerpt'] }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    </section>
@endif

@if(!empty($categoryFaqs))
    <section class="mt-5">
        <h2 class="h4 fw-bold mb-3">{{ __('store.sections.faq_title') }}</h2>
        <div class="d-grid gap-2">
            @foreach($categoryFaqs as $faq)
                <div class="vk-security-node">
                    <h3 class="h6 fw-bold mb-1">{{ $faq['q'] }}</h3>
                    <p class="small vk-text-muted mb-0">{{ $faq['a'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
