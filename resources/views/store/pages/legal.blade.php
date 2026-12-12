@extends('layouts.store')

@section('title', $pageTitle . ' — ' . $brandName)

@section('content')
<div class="vk-card p-4 p-lg-5">
    <h1 class="h2 fw-bold mb-4">{{ $pageTitle }}</h1>
    <p class="lead vk-text-muted mb-4">{{ $pageBody }}</p>
    <p class="small vk-text-muted mb-0">{{ __('store.footer.disclaimer') }}</p>
</div>
@endsection
