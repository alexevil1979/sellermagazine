@extends('layouts.store')

@section('title', __('store.hero.seo_title', ['brand' => $brandName]))
@section('meta_description', __('store.hero.seo_description'))

@push('schema')
@if(isset($websiteSchema))
<script type="application/ld+json">@json($websiteSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@if(isset($faqSchema))
<script type="application/ld+json">@json($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@endpush

@section('content')
<section class="vk-hero mb-5">
    <div class="row align-items-center g-4 g-lg-5">
        <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="vk-status-pill">
                    <span class="vk-pulse-dot"></span>
                    {{ __('store.vault2027.status_live') }}
                </span>
                <span class="badge rounded-pill vk-badge-region px-3 py-2">{{ __('store.hero.badge') }}</span>
            </div>

            <h1 class="vk-hero-title mb-3">{{ __('store.hero.title') }}</h1>
            <p class="lead vk-text-muted mb-4">{{ __('store.hero.subtitle') }}</p>

            <div id="vk-region-assistant"
                 class="vk-card p-3 mb-4 d-none border-info border-opacity-25"
                 data-catalog-url="{{ route('store.catalog', ['locale' => $currentLocale]) }}"
                 data-label="{{ __('store.vault2027.region_match_label') }}">
            </div>

            <div class="d-flex flex-wrap gap-3 mb-4">
                <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary btn-lg px-4">
                    <i class="bi bi-grid-fill me-2"></i>{{ __('store.hero.browse_catalog') }}
                </a>
                <a href="{{ route('store.order-lookup', ['locale' => $currentLocale]) }}" class="btn vk-btn-glass btn-lg px-4">
                    <i class="bi bi-search me-2 text-info"></i>{{ __('store.hero.check_order') }}
                </a>
            </div>

            <div class="row g-2 g-md-3">
                <div class="col-6 col-sm-3">
                    <div class="vk-card p-2 p-md-3 text-center h-100 d-flex flex-column justify-content-center">
                        <div class="fs-5 fw-bold vk-price vk-mono" data-countup="{{ $vaultStats['total_products'] ?? 0 }}">
                            {{ number_format((int) ($vaultStats['total_products'] ?? 0)) }}
                        </div>
                        <div class="small vk-text-muted lh-sm">{{ __('store.nav.catalog') }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="vk-card p-2 p-md-3 text-center h-100 d-flex flex-column justify-content-center">
                        <div class="fs-5 fw-bold text-light vk-mono" data-countup="{{ $vaultStats['total_categories'] ?? 0 }}">
                            {{ $vaultStats['total_categories'] ?? 0 }}
                        </div>
                        <div class="small vk-text-muted lh-sm">{{ __('store.sections.categories_title') }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="vk-card p-2 p-md-3 text-center h-100 d-flex flex-column justify-content-center">
                        <div class="fs-5 fw-bold text-info vk-mono">USD</div>
                        <div class="small vk-text-muted lh-sm">{{ __('store.hero.stat_currency') }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="vk-card p-2 p-md-3 text-center h-100 d-flex flex-column justify-content-center">
                        <div class="fs-5 fw-bold text-light vk-mono">24/7</div>
                        <div class="small vk-text-muted lh-sm">{{ __('store.footer.support') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="vk-vault-stage" data-tilt>
                <div class="vk-vault-ring" aria-hidden="true"></div>
                <div class="vk-vault-ring-2" aria-hidden="true"></div>

                <div class="vk-vault-token-card" id="vk-hero-vault-card" tabindex="0" role="button" aria-label="{{ __('store.vault2027.hover_decrypt') }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="vk-mono small text-info"><i class="bi bi-shield-check me-1"></i>VAULT-CORE v2.7</span>
                        <span class="badge vk-badge-stock"><span class="vk-pulse-dot me-1"></span>AES-256</span>
                    </div>

                    <div class="vk-vault-cipher-display mb-3"
                         dir="ltr"
                         id="vk-hero-cipher-text"
                         data-encrypted="VKEY-••••-9F4A-••••"
                         data-decrypted="VKEY-PSN2-7X9K-VERIFIED">
                        VKEY-••••-9F4A-••••
                    </div>

                    <div class="d-grid gap-2 small vk-text-muted mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-lock-fill text-info"></i>
                            <span>{{ __('store.vault2027.vault_telemetry_encrypted') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-globe2 text-info"></i>
                            <span>{{ __('store.vault2027.vault_telemetry_region') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-lightning-charge-fill text-warning"></i>
                            <span>{{ __('store.vault2027.vault_telemetry_instant') }}</span>
                        </div>
                    </div>

                    <div class="text-center small vk-mono text-info opacity-75" id="vk-hero-vault-hint">
                        {{ __('store.vault2027.hover_decrypt') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mb-5 vk-reveal">
    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold mb-1">{{ __('store.sections.categories_title') }}</h2>
            <p class="vk-text-muted mb-0">{{ __('store.sections.categories_subtitle') }}</p>
        </div>
        @if($categories->count() > 12)
            <button type="button"
                    id="vk-toggle-brands-btn"
                    class="btn btn-sm vk-btn-glass"
                    data-show-text="{{ __('store.vault2027.show_all_brands', ['count' => $categories->count()]) }}"
                    data-hide-text="{{ __('store.vault2027.hide_extra_brands') }}">
                {{ __('store.vault2027.show_all_brands', ['count' => $categories->count()]) }}
            </button>
        @endif
    </div>
    <div class="row g-3" id="vk-categories-grid">
        @foreach($categories as $idx => $category)
            <div class="col-6 col-md-4 col-lg-3 {{ $idx >= 12 ? 'd-none vk-extra-brand' : '' }}">
                <a href="{{ route('store.category', ['locale' => $currentLocale, 'categorySlug' => $category->slug]) }}"
                   class="card vk-card vk-card-hover vk-card-spatial p-3 text-decoration-none link-light h-100"
                   data-tilt>
                    <div class="d-flex align-items-center gap-3">
                        @if($category->logo_url)
                            <img src="{{ $category->logo_url }}" alt="{{ $category->t('name') }}" class="vk-cat-logo" loading="lazy">
                        @else
                            <div class="fs-2 text-info flex-shrink-0"><i class="bi {{ $category->icon ?: 'bi-box' }}"></i></div>
                        @endif
                        <div class="vk-flex-min-0">
                            <h3 class="h6 fw-bold mb-1 text-truncate">{{ $category->t('name') }}</h3>
                            <span class="badge text-bg-dark border border-secondary vk-mono">
                                {{ __('store.catalog.products_count', ['count' => $category->products_count]) }}
                            </span>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</section>

<section class="mb-5 vk-reveal">
    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold mb-1">{{ __('store.sections.featured_title') }}</h2>
            <p class="vk-text-muted mb-0">{{ __('store.sections.featured_subtitle') }}</p>
        </div>
        <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn vk-btn-glass btn-sm">
            {{ __('store.sections.view_all') }} &rarr;
        </a>
    </div>
    <div class="row g-3">
        @foreach($featuredProducts as $product)
            @include('store.partials._product_card', ['product' => $product])
        @endforeach
    </div>
</section>

<section class="mb-5 vk-reveal">
    <h2 class="h3 fw-bold mb-3">{{ __('store.sections.advantages_title', ['brand' => $brandName]) }}</h2>
    <div class="row g-3">
        @foreach(__('store.advantages') as $adv)
            <div class="col-md-6 col-lg-3">
                <div class="vk-card vk-card-spatial p-4 h-100" data-tilt>
                    <div class="vk-brand-icon mb-3"><i class="bi {{ $adv['icon'] }} fs-5"></i></div>
                    <h3 class="h6 fw-bold">{{ $adv['title'] }}</h3>
                    <p class="small vk-text-muted mb-0">{{ $adv['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="mb-5 vk-reveal">
    <h2 class="h3 fw-bold mb-3">{{ __('store.sections.how_to_buy_title') }}</h2>
    <div class="vk-journey-track">
        <div class="vk-journey-fill" id="vk-journey-fill"></div>
    </div>
    <div class="row g-3">
        @foreach(__('store.how_steps') as $index => $step)
            <div class="col-md-6 col-lg-3">
                <div class="vk-card vk-journey-step p-4 h-100 {{ $index === 0 ? 'is-active' : '' }}"
                     data-step-index="{{ $index + 1 }}">
                    <div class="vk-price vk-mono fs-4 mb-2">{{ $step['step'] }}</div>
                    <h3 class="h6 fw-bold">{{ $step['title'] }}</h3>
                    <p class="small vk-text-muted mb-0">{{ $step['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="mb-5 vk-reveal">
    <div class="vk-card vk-trust-vault p-4 p-lg-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <span class="vk-status-pill mb-2"><span class="vk-pulse-dot"></span>ZERO-TRUST ARCHITECTURE</span>
                <h2 class="h4 fw-bold mb-1">{{ __('store.vault2027.trust_center_title') }}</h2>
                <p class="small vk-text-muted mb-0">{{ __('store.vault2027.trust_center_subtitle') }}</p>
            </div>
            <button class="btn vk-btn-glass" type="button" data-bs-toggle="collapse" data-bs-target="#vkTrustCollapse" aria-expanded="false">
                <i class="bi bi-cpu me-2 text-info"></i>{{ __('store.vault2027.trust_expand_btn') }}
            </button>
        </div>

        <div class="collapse mt-4" id="vkTrustCollapse">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="vk-security-node h-100">
                        <div class="vk-mono small text-info mb-1">01 // AES-256-CBC</div>
                        <p class="small vk-text-muted mb-0">{{ __('store.vault2027.vault_telemetry_encrypted') }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="vk-security-node h-100">
                        <div class="vk-mono small text-info mb-1">02 // HMAC WEBHOOKS</div>
                        <p class="small vk-text-muted mb-0">{{ __('store.vault2027.vault_telemetry_region') }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="vk-security-node h-100">
                        <div class="vk-mono small text-info mb-1">03 // INSTANT RELEASE</div>
                        <p class="small vk-text-muted mb-0">{{ __('store.vault2027.vault_telemetry_instant') }}</p>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 vk-security-node">
                <div class="vk-mono small text-info"
                     dir="ltr"
                     id="vk-trust-cipher-preview"
                     data-encrypted="SHA256::ENC[8a3f...c91b] // LOCKED"
                     data-decrypted="KEY::VK-9027-X4M2-88QP // UNLOCKED">
                    SHA256::ENC[8a3f...c91b] // LOCKED
                </div>
                <button type="button" class="btn btn-sm vk-btn-primary" id="vk-sim-decrypt-btn">
                    <i class="bi bi-unlock me-1"></i>{{ __('store.vault2027.simulate_decrypt') }}
                </button>
            </div>
        </div>
    </div>
</section>

<section class="mb-5 vk-reveal">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h3 fw-bold mb-0">{{ __('store.sections.faq_title') }}</h2>
        <div style="min-width: 240px;">
            <input type="search" id="vk-faq-search" class="form-control form-control-sm" placeholder="{{ __('store.vault2027.faq_search_placeholder') }}">
        </div>
    </div>
    <div class="accordion" id="homeFaqAccordion">
        @foreach(__('store.faq_items') as $index => $faq)
            <div class="accordion-item vk-card mb-2 border-0 vk-faq-row">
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

@if(!empty($featuredGuides))
<section class="mb-5 vk-reveal">
    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
        <div>
            <h2 class="h3 fw-bold mb-1">{{ __('store.nav.guides') }}</h2>
        </div>
        <a href="{{ route('store.guides', ['locale' => $currentLocale]) }}" class="btn vk-btn-glass btn-sm">
            {{ __('store.sections.view_all') }} &rarr;
        </a>
    </div>
    <div class="row g-3">
        @foreach($featuredGuides as $g)
            <div class="col-md-6 col-lg-3">
                <a href="{{ route('store.guides.show', ['locale' => $currentLocale, 'slug' => $g['slug']]) }}"
                   class="card vk-card vk-card-hover p-3 text-decoration-none link-light h-100">
                    <span class="badge vk-badge-region align-self-start mb-2">{{ $g['badge'] }}</span>
                    <h3 class="h6 fw-bold mb-1">{{ $g['title'] }}</h3>
                    <p class="small vk-text-muted mb-0">{{ $g['excerpt'] }}</p>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endif

<section class="vk-card vk-card-spatial p-4 p-lg-5 text-center vk-reveal" data-tilt>
    <h2 class="h4 fw-bold mb-2">{{ __('store.sections.support_cta_title') }}</h2>
    <p class="vk-text-muted mb-3">{{ __('store.sections.support_cta_text') }}</p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="{{ route('store.contacts', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary px-4">
            {{ __('store.sections.contact_support') }}
        </a>
        <div class="btn vk-btn-glass vk-mono d-inline-flex flex-wrap align-items-center justify-content-center gap-2">
            <a href="mailto:{{ $supportEmail }}" class="link-info text-decoration-none">{{ $supportEmail }}</a>
            <span class="opacity-50">•</span>
            <a href="https://t.me/{{ ltrim($supportTelegram, '@') }}" target="_blank" rel="noopener" class="link-info text-decoration-none">{{ $supportTelegram }}</a>
        </div>
    </div>
</section>
@endsection
