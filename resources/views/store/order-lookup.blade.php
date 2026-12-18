@extends('layouts.store')

@section('title', __('store.order.lookup_title') . ' — ' . $brandName)
@section('robots_meta', 'noindex, nofollow')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <h1 class="h2 fw-bold mb-2">{{ __('store.order.lookup_title') }}</h1>
        <p class="vk-text-muted mb-4">{{ __('store.order.lookup_subtitle') }}</p>

        <form method="POST" action="{{ route('store.order-lookup.submit', ['locale' => $currentLocale]) }}" class="vk-card p-4 mb-4">
            @csrf

            @if($errors->any())
                <div class="alert alert-danger small">{{ $errors->first() }}</div>
            @endif

            <div class="mb-3">
                <label class="form-label">{{ __('store.order.order_number') }}</label>
                <input type="text" name="order_number" class="form-control" required placeholder="ORD-20261213-XXXXXX"
                       value="{{ old('order_number') }}">
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('store.order.access_token') }}</label>
                <input type="text" name="token" class="form-control" value="{{ old('token') }}">
            </div>

            <div class="mb-4">
                <label class="form-label">{{ __('store.order.email') }}</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}">
            </div>

            <button type="submit" class="btn vk-btn-primary w-100">{{ __('store.order.lookup_button') }}</button>
        </form>

        @if($emailMatchedOrder)
            <div class="vk-card p-4">
                <div class="alert alert-info small mb-3">{{ __('store.order.email_only_notice') }}</div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 fw-bold mb-0">{{ $emailMatchedOrder->order_number }}</h2>
                    <span class="badge text-bg-{{ $emailMatchedOrder->status->color() }}">{{ $emailMatchedOrder->status->label() }}</span>
                </div>
                <div class="small vk-text-muted mb-3">
                    {{ __('store.order.payment_status') }}: <strong>{{ $emailMatchedOrder->payment_status->label() }}</strong> •
                    {{ __('store.order.delivery_status') }}: <strong>{{ $emailMatchedOrder->delivery_status->label() }}</strong> •
                    ${{ number_format((float) $emailMatchedOrder->total_usd, 2) }} {{ $emailMatchedOrder->currency }}
                </div>
                <ul class="list-unstyled small mb-0">
                    @foreach($emailMatchedOrder->statusHistories as $entry)
                        <li class="mb-1 vk-text-muted">
                            <span class="text-light">{{ strtoupper($entry->to_status) }}</span>
                            — {{ $entry->created_at?->format('Y-m-d H:i') }}
                            @if($entry->comment) ({{ $entry->comment }}) @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
