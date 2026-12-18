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
<h1 class="h2 fw-bold mb-4">{{ __('store.sections.faq_title') }}</h1>
<div class="accordion mb-4" id="faqPageAccordion">
    @foreach(__('store.faq_items') as $index => $faq)
        <div class="accordion-item vk-card mb-2 border-0">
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
