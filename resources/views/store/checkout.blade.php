@extends('layouts.store')

@section('title', __('store.checkout.title') . ' — ' . $brandName)

@section('content')
<h1 class="h2 fw-bold mb-4">{{ __('store.checkout.title') }}</h1>

<div class="row g-4">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('store.checkout.store', ['locale' => $currentLocale]) }}" class="vk-card p-4">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">

            <h2 class="h5 fw-bold mb-3">{{ __('store.checkout.customer_details') }}</h2>

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-3">
                <label class="form-label">{{ __('store.checkout.name') }}</label>
                <input type="text" name="name" class="form-control" required
                       value="{{ old('name', $customer?->name) }}">
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('store.checkout.email') }}</label>
                    <input type="email" name="email" class="form-control" required
                           value="{{ old('email', $customer?->email) }}" @readonly($customer !== null)>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('store.checkout.telegram') }}</label>
                    <input type="text" name="telegram" class="form-control" placeholder="@username"
                           value="{{ old('telegram', $customer?->telegram) }}">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('store.checkout.quantity') }}</label>
                @php
                    $maxQty = $product->delivery_mode === \App\Enums\DeliveryMode::Auto
                        ? max(1, min(20, $product->availableStockCount()))
                        : 20;
                @endphp
                <input type="number" name="quantity" class="form-control" min="1" max="{{ $maxQty }}"
                       value="{{ old('quantity', 1) }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('store.checkout.notes') }}</label>
                <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="accept_terms" value="1" id="acceptTerms" required>
                <label class="form-check-label small" for="acceptTerms">{{ __('store.checkout.accept_terms') }}</label>
            </div>

            <button type="submit" class="btn vk-btn-primary btn-lg w-100">
                {{ __('store.checkout.submit_order') }}
            </button>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="vk-card p-4">
            <h2 class="h5 fw-bold mb-3">{{ __('store.checkout.summary') }}</h2>
            <div class="fw-semibold mb-1">{{ $product->t('name') }}</div>
            <div class="small vk-text-muted mb-3">{{ $product->region }} • {{ $product->sku }}</div>
            <hr class="border-secondary">
            <div class="d-flex justify-content-between mb-2">
                <span class="vk-text-muted">{{ __('store.checkout.unit_price') }}</span>
                <span>${{ number_format((float) $product->price_usd, 2) }} USD</span>
            </div>
            <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                <span>{{ __('store.checkout.total') }}</span>
                <span class="vk-price">${{ number_format((float) $product->price_usd, 2) }} USD</span>
            </div>
            <div class="small vk-text-muted">
                <i class="bi bi-shield-lock me-1"></i>{{ __('store.checkout.security_note') }}
            </div>
        </div>
    </div>
</div>
@endsection
