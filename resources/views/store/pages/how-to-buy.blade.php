@extends('layouts.store')

@section('title', __('store.nav.how_to_buy') . ' — ' . $brandName)

@push('schema')
@if(isset($howToSchema))
<script type="application/ld+json">@json($howToSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@if(isset($breadcrumbSchema))
<script type="application/ld+json">@json($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@endpush

@section('content')
<h1 class="h2 fw-bold mb-4">{{ __('store.sections.how_to_buy_title') }}</h1>
<div class="row g-3 mb-4">
    @foreach(__('store.how_steps') as $step)
        <div class="col-md-6">
            <div class="vk-card p-4 h-100">
                <div class="vk-price fs-3 mb-2">{{ $step['step'] }}</div>
                <h2 class="h5 fw-bold">{{ $step['title'] }}</h2>
                <p class="vk-text-muted mb-0">{{ $step['text'] }}</p>
            </div>
        </div>
    @endforeach
</div>
<a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary">
    {{ __('store.hero.browse_catalog') }}
</a>
@endsection
