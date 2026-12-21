@extends('layouts.store')

@section('title', __('store.nav.faq') . ' — ' . $brandName)

@push('schema')
@if(isset($faqSchema))
<script type="application/ld+json">@json($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@if(isset($breadcrumbSchema))
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h2 fw-bold mb-0">{{ __('store.sections.faq_title') }}</h1>
    <div style="min-width: 240px;">
        <input type="search" id="vk-faq-search" class="form-control form-control-sm" placeholder="{{ __('store.vault2027.faq_search_placeholder') }}">
    </div>
</div>
<div class="accordion mb-4" id="faqPageAccordion">
    @foreach(__('store.faq_items') as $index => $faq)
        <div class="accordion-item vk-card mb-2 border-0 vk-faq-row">
            <h2 class="accordion-header">
                <button class="accordion-button {{ $index > 0 ? 'collapsed' : '' }} bg-transparent text-light fw-semibold"
                        type="button" data-bs-toggle="collapse" data-bs-target="#faq-page-{{ $index }}">
                    {{ $faq['q'] }}
                </button>
            </h2>
            <div id="faq-page-{{ $index }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}" data-bs-parent="#faqPageAccordion">
                <div class="accordion-body vk-text-muted">{{ $faq['a'] }}</div>
            </div>
        </div>
    @endforeach
</div>
<a href="{{ route('store.contacts', ['locale' => $currentLocale]) }}" class="btn btn-outline-info">
    {{ __('store.sections.contact_support') }}
</a>
@endsection
