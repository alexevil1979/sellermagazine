@extends('layouts.store')

@php
    $siteUrl = url('/');
    $replacements = [
        ':brand' => $brandName,
        ':email' => $supportEmail,
        ':telegram' => $supportTelegram,
        ':url' => $siteUrl,
    ];
    $telegramUrl = 'https://t.me/' . ltrim($supportTelegram, '@');
@endphp

@section('title', $pageTitle . ' — ' . $brandName)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $pageBody), 158, ''))

@push('schema')
@if(isset($breadcrumbSchema))
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('store.home', ['locale' => $currentLocale]) }}">{{ __('store.nav.home') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
    </ol>
</nav>

<div class="d-flex flex-wrap gap-2 mb-4 d-print-none" aria-label="{{ __('legal.doc_links_title') }}">
    <a href="{{ route('store.terms', ['locale' => $currentLocale]) }}"
       class="btn btn-sm {{ ($pageType ?? '') === 'terms' ? 'vk-btn-primary' : 'vk-btn-glass' }}">
        {{ __('legal.terms_title') }}
    </a>
    <a href="{{ route('store.privacy', ['locale' => $currentLocale]) }}"
       class="btn btn-sm {{ ($pageType ?? '') === 'privacy' ? 'vk-btn-primary' : 'vk-btn-glass' }}">
        {{ __('legal.privacy_title') }}
    </a>
    <a href="{{ route('store.refunds', ['locale' => $currentLocale]) }}"
       class="btn btn-sm {{ ($pageType ?? '') === 'refunds' ? 'vk-btn-primary' : 'vk-btn-glass' }}">
        {{ __('legal.refunds_title') }}
    </a>
</div>

<article class="vk-card p-4 p-lg-5">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-2">{{ $pageTitle }}</h1>
            <div class="small vk-text-muted d-flex flex-wrap gap-3">
                <span><strong>{{ __('legal.site_label') }}:</strong> <a href="{{ $siteUrl }}" class="link-info text-decoration-none">{{ $siteUrl }}</a></span>
                <span><strong>Email:</strong> <a href="mailto:{{ $supportEmail }}" class="link-info text-decoration-none">{{ $supportEmail }}</a></span>
                <span><strong>Telegram:</strong> <a href="{{ $telegramUrl }}" target="_blank" rel="noopener" class="link-info text-decoration-none">{{ $supportTelegram }}</a></span>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge text-bg-dark border border-secondary vk-mono">{{ __('store.legal.updated_label', ['date' => $lastUpdated]) }}</span>
            <button type="button" onclick="window.print()" class="btn btn-sm vk-btn-glass d-print-none">
                <i class="bi bi-printer me-1 text-info"></i>{{ __('legal.print_pdf') }}
            </button>
        </div>
    </div>

    <p class="lead vk-text-muted mb-4">{{ strtr((string) $pageBody, $replacements) }}</p>

    @if(!empty($sections) && is_array($sections))
        <div class="d-grid gap-3 mb-4">
            @foreach($sections as $section)
                <section class="p-3 p-lg-4 rounded-3 border border-secondary border-opacity-25 bg-black bg-opacity-25">
                    <h2 class="h5 fw-bold text-info mb-3">{{ $section['title'] ?? '' }}</h2>

                    @if(!empty($section['paragraphs']) && is_array($section['paragraphs']))
                        <div class="d-grid gap-2">
                            @foreach($section['paragraphs'] as $paragraph)
                                <p class="small vk-text-muted mb-0 lh-lg">{{ strtr((string) $paragraph, $replacements) }}</p>
                            @endforeach
                        </div>
                    @elseif(!empty($section['text']))
                        <p class="small vk-text-muted mb-0 lh-lg">{{ strtr((string) $section['text'], $replacements) }}</p>
                    @endif

                    @if(!empty($section['bullets']) && is_array($section['bullets']))
                        <ul class="small vk-text-muted mt-2 mb-0 ps-3 d-grid gap-1 lh-lg">
                            @foreach($section['bullets'] as $bullet)
                                <li>{{ strtr((string) $bullet, $replacements) }}</li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    @endif

    <div class="p-3 p-lg-4 rounded-3 border border-info border-opacity-25 small mb-3 bg-black bg-opacity-25">
        <div class="fw-bold text-info mb-1">{{ __('legal.operator_title') }}</div>
        <p class="vk-text-muted mb-2">{{ strtr((string) __('legal.operator_text'), $replacements) }}</p>
        <div class="d-flex flex-wrap gap-3 align-items-center">
            <span><i class="bi bi-envelope text-info me-1"></i><a href="mailto:{{ $supportEmail }}" class="link-info text-decoration-none">{{ $supportEmail }}</a></span>
            <span><i class="bi bi-telegram text-info me-1"></i><a href="{{ $telegramUrl }}" target="_blank" rel="noopener" class="link-info text-decoration-none">{{ $supportTelegram }}</a></span>
            <a href="{{ route('store.contacts', ['locale' => $currentLocale]) }}" class="link-info fw-semibold">
                {{ __('store.sections.contact_support') }} &rarr;
            </a>
        </div>
    </div>

    <p class="small vk-text-muted mb-0">{{ __('store.footer.disclaimer') }}</p>
</article>
@endsection
