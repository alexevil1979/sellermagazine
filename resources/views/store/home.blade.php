@extends('layouts.store')

@section('title', $brandName . ' — ' . __('store.hero.title'))

@section('content')
<section class="vk-hero mb-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge rounded-pill vk-badge-region mb-3 px-3 py-2">{{ __('store.hero.badge') }}</span>
            <h1 class="display-5 fw-bold mb-3">{{ __('store.hero.title') }}</h1>
            <p class="lead vk-text-muted mb-4">{{ __('store.hero.subtitle') }}</p>
            <div class="d-flex flex-wrap gap-3">
                <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary btn-lg px-4">
                    <i class="bi bi-grid-fill me-2"></i>{{ __('store.hero.browse_catalog') }}
                </a>
                <a href="{{ route('store.order-lookup', ['locale' => $currentLocale]) }}" class="btn btn-outline-light btn-lg px-4">
                    <i class="bi bi-search me-2"></i>{{ __('store.hero.check_order') }}
                </a>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="vk-card p-4 d-grid gap-3">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-lightning-charge-fill fs-3 text-info"></i>
                    <span class="fw-semibold">{{ __('store.hero.stat_delivery') }}</span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-currency-dollar fs-3 text-info"></i>
                    <span class="fw-semibold">{{ __('store.hero.stat_currency') }}</span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-headset fs-3 text-info"></i>
                    <span class="fw-semibold">{{ __('store.hero.stat_support') }}</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold mb-1">{{ __('store.sections.categories_title') }}</h2>
            <p class="vk-text-muted mb-0">{{ __('store.sections.categories_subtitle') }}</p>
        </div>
    </div>
    <div class="row g-3">
        @foreach($categories as $category)
            <div class="col-6 col-md-4 col-lg-3">
                <a href="{{ route('store.category', ['locale' => $currentLocale, 'categorySlug' => $category->slug]) }}"
                   class="card vk-card vk-card-hover p-3 text-decoration-none link-light h-100">
                    <div class="d-flex align-items-center gap-3">
                        @if($category->logo_url)
                            <img src="{{ $category->logo_url }}" alt="{{ $category->t('name') }}" class="vk-cat-logo" loading="lazy">
                        @else
                            <div class="fs-2 text-info"><i class="bi {{ $category->icon ?: 'bi-box' }}"></i></div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="h6 fw-bold mb-1 text-truncate">{{ $category->t('name') }}</h3>
                            <span class="badge text-bg-dark border border-secondary">
                                {{ __('store.catalog.products_count', ['count' => $category->products_count]) }}
                            </span>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold mb-1">{{ __('store.sections.featured_title') }}</h2>
            <p class="vk-text-muted mb-0">{{ __('store.sections.featured_subtitle') }}</p>
        </div>
        <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn btn-outline-info btn-sm">
            {{ __('store.sections.view_all') }}
        </a>
    </div>
    <div class="row g-3">
        @foreach($featuredProducts as $product)
            @include('store.partials._product_card', ['product' => $product])
        @endforeach
    </div>
</section>

<section class="mb-5">
    <h2 class="h3 fw-bold mb-3">{{ __('store.sections.advantages_title', ['brand' => $brandName]) }}</h2>
    <div class="row g-3">
        @foreach(__('store.advantages') as $adv)
            <div class="col-md-6 col-lg-3">
                <div class="vk-card p-4 h-100">
                    <i class="bi {{ $adv['icon'] }} fs-2 text-info mb-3 d-block"></i>
                    <h3 class="h6 fw-bold">{{ $adv['title'] }}</h3>
                    <p class="small vk-text-muted mb-0">{{ $adv['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="mb-5">
    <h2 class="h3 fw-bold mb-3">{{ __('store.sections.how_to_buy_title') }}</h2>
    <div class="row g-3">
        @foreach(__('store.how_steps') as $step)
            <div class="col-md-6 col-lg-3">
                <div class="vk-card p-4 h-100">
                    <div class="vk-price fs-4 mb-2">{{ $step['step'] }}</div>
                    <h3 class="h6 fw-bold">{{ $step['title'] }}</h3>
                    <p class="small vk-text-muted mb-0">{{ $step['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="mb-5">
    <h2 class="h3 fw-bold mb-3">{{ __('store.sections.faq_title') }}</h2>
    <div class="accordion" id="homeFaqAccordion">
        @foreach(__('store.faq_items') as $index => $faq)
            <div class="accordion-item vk-card mb-2 border-0">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed bg-transparent text-light fw-semibold"
                            type="button" data-bs-toggle="collapse" data-bs-target="#faq-{{ $index }}">
                        {{ $faq['q'] }}
                    </button>
                </h2>
                <div id="faq-{{ $index }}" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                    <div class="accordion-body vk-text-muted">{{ $faq['a'] }}</div>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="vk-card p-4 p-lg-5 text-center">
    <h2 class="h4 fw-bold mb-2">{{ __('store.sections.support_cta_title') }}</h2>
    <p class="vk-text-muted mb-3">{{ __('store.sections.support_cta_text') }}</p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="{{ route('store.contacts', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary">
            {{ __('store.sections.contact_support') }}
        </a>
        <span class="btn btn-outline-secondary disabled">{{ $supportEmail }} • {{ $supportTelegram }}</span>
    </div>
</section>
@endsection
