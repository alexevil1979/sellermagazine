@extends('layouts.store')

@section('title', ($activeCategory ? $activeCategory->t('name') : __('store.catalog.title')) . ' — ' . $brandName)

@section('content')
<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h2 fw-bold mb-1">{{ $activeCategory ? $activeCategory->t('name') : __('store.catalog.title') }}</h1>
        <p class="vk-text-muted mb-0">{{ $activeCategory ? $activeCategory->t('description') : __('store.catalog.subtitle') }}</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}"
       class="btn btn-sm {{ !$activeCategory ? 'vk-btn-primary' : 'btn-outline-secondary' }}">
        {{ __('store.catalog.all_categories') }}
    </a>
    @foreach($categories as $category)
        <a href="{{ route('store.category', ['locale' => $currentLocale, 'categorySlug' => $category->slug]) }}"
           class="btn btn-sm d-inline-flex align-items-center gap-1 {{ $activeCategory && $activeCategory->id === $category->id ? 'vk-btn-primary' : 'btn-outline-secondary' }}">
            @if($category->logo_url)
                <img src="{{ $category->logo_url }}" alt="" class="vk-cat-pill-logo" loading="lazy">
            @endif
            <span>{{ $category->t('name') }}</span>
            @if(isset($category->products_count))
                <span class="opacity-75">({{ $category->products_count }})</span>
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
            <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn btn-sm btn-outline-secondary">{{ __('store.catalog.reset_filters') }}</a>
        </div>
    </div>
</form>

<div id="vk-catalog-grid">
    @include('store.partials._catalog_grid', ['products' => $products])
</div>
@endsection
