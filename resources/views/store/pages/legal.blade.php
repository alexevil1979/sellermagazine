@extends('layouts.store')

@section('title', $pageTitle . ' — ' . $brandName)

@section('content')
<div class="vk-card p-4 p-lg-5">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h1 class="h2 fw-bold mb-0">{{ $pageTitle }}</h1>
        <span class="badge text-bg-dark border border-secondary">{{ __('store.legal.updated_label', ['date' => $lastUpdated]) }}</span>
    </div>

    <p class="lead vk-text-muted mb-4">{{ $pageBody }}</p>

    @if(!empty($sections) && is_array($sections))
        <div class="d-grid gap-3 mb-4">
            @foreach($sections as $section)
                <div class="p-3 rounded-3 border border-secondary border-opacity-25 bg-black bg-opacity-25">
                    <h2 class="h6 fw-bold text-info mb-2">{{ $section['title'] ?? '' }}</h2>
                    <p class="small vk-text-muted mb-0">
                        {{ strtr((string) ($section['text'] ?? ''), [
                            ':brand' => $brandName,
                            ':email' => $supportEmail,
                            ':telegram' => $supportTelegram,
                        ]) }}
                    </p>
                </div>
            @endforeach
        </div>
    @endif

    <div class="p-3 rounded-3 border border-info border-opacity-25 small mb-3">
        <strong>{{ __('store.footer.support') }}:</strong>
        <span>{{ $supportEmail }}</span> •
        <span>{{ $supportTelegram }}</span> •
        <a href="{{ route('store.contacts', ['locale' => $currentLocale]) }}" class="link-info">
            {{ __('store.sections.contact_support') }}
        </a>
    </div>

    <p class="small vk-text-muted mb-0">{{ __('store.footer.disclaimer') }}</p>
</div>
@endsection
