@extends('layouts.store')

@section('title', __('store.checkout.title') . ' — ' . $brandName)
@section('robots_meta', 'noindex, nofollow')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h2 fw-bold mb-0">{{ __('store.checkout.title') }}</h1>
    <span class="vk-status-pill"><span class="vk-pulse-dot"></span>{{ __('store.vault2027.status_live') }}</span>
</div>

<div class="vk-checkout-stepper mb-4">
    <div class="vk-checkout-step is-active">
        <span class="vk-mono fw-bold text-info">01</span>
        <span>{{ __('store.vault2027.checkout_step_1') }}</span>
    </div>
    <div class="vk-checkout-step">
        <span class="vk-mono fw-bold text-info">02</span>
        <span>{{ __('store.vault2027.checkout_step_2') }}</span>
    </div>
    <div class="vk-checkout-step">
        <span class="vk-mono fw-bold text-info">03</span>
        <span>{{ __('store.vault2027.checkout_step_3') }}</span>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <form method="POST"
              id="vk-checkout-form"
              action="{{ route('store.checkout.store', ['locale' => $currentLocale]) }}"
              class="vk-card p-4"
              data-encrypting-label="{{ __('store.vault2027.checkout_encrypting') }}">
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
                    $hasDynamicFields = is_array($product->required_fields) && count($product->required_fields) > 0;
                    $maxQty = match ($product->delivery_mode) {
                        \App\Enums\DeliveryMode::Auto => max(1, min(20, $product->availableStockCount())),
                        \App\Enums\DeliveryMode::FkWalletApi => $hasDynamicFields ? 1 : 10,
                        default => 20,
                    };
                @endphp
                <input type="number" name="quantity" id="vk-checkout-qty" class="form-control" min="1" max="{{ $maxQty }}"
                       value="{{ old('quantity', 1) }}" @readonly($maxQty === 1) required>
            </div>

            @if(is_array($product->required_fields) && count($product->required_fields) > 0)
                <div class="vk-security-node mb-3 border-info border-opacity-25">
                    <div class="small fw-bold text-info mb-2">
                        <i class="bi bi-sliders me-1"></i>{{ __('store.checkout.product_fields_title') }}
                    </div>
                    @foreach($product->required_fields as $field)
                        @php
                            $fieldKey = (string) ($field['key'] ?? '');
                            $fieldLabel = (string) ($field['label'] ?? $field['placeholder'] ?? $fieldKey);
                            $fieldPlaceholder = (string) ($field['placeholder'] ?? '');
                            $fieldInfo = (string) ($field['info'] ?? '');
                            $fieldRequired = ! empty($field['required']);
                            $fieldValues = is_array($field['values'] ?? null) ? $field['values'] : [];
                        @endphp
                        @continue($fieldKey === '')
                        <div class="mb-2">
                            <label class="form-label small mb-1">
                                {{ $fieldLabel }}@if($fieldRequired) <span class="text-danger">*</span>@endif
                            </label>
                            @if($fieldValues !== [])
                                <select name="customer_fields[{{ $fieldKey }}]" class="form-select form-select-sm" @required($fieldRequired)>
                                    <option value="">--</option>
                                    @foreach($fieldValues as $opt)
                                        @php
                                            $optVal = is_array($opt) ? (string) ($opt['value'] ?? $opt['id'] ?? $opt['key'] ?? '') : (string) $opt;
                                            $optLabel = is_array($opt) ? (string) ($opt['label'] ?? $opt['name'] ?? $optVal) : $optVal;
                                        @endphp
                                        <option value="{{ $optVal }}" @selected(old("customer_fields.{$fieldKey}") === $optVal)>{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text"
                                       name="customer_fields[{{ $fieldKey }}]"
                                       class="form-control form-control-sm"
                                       placeholder="{{ $fieldPlaceholder }}"
                                       value="{{ old("customer_fields.{$fieldKey}") }}"
                                       @required($fieldRequired)>
                            @endif
                            @php
                                $fieldInfo = trim((string) preg_replace('/\s*\^[^\s]*\$\s*\d*\s*$/u', '', $fieldInfo));
                            @endphp
                            @if($fieldInfo !== '')
                                <div class="form-text vk-text-muted small">{{ $fieldInfo }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mb-3">
                <label class="form-label">{{ __('store.checkout.notes') }}</label>
                <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="accept_terms" value="1" id="acceptTerms" required>
                <label class="form-check-label small" for="acceptTerms">
                    {{ __('store.checkout.accept_terms') }}
                    <span class="d-inline-flex flex-wrap gap-2 ms-1">
                        <a href="{{ route('store.terms', ['locale' => $currentLocale]) }}" target="_blank" rel="noopener" class="link-info text-decoration-underline">{{ __('store.legal.terms_title') }}</a>
                        <a href="{{ route('store.privacy', ['locale' => $currentLocale]) }}" target="_blank" rel="noopener" class="link-info text-decoration-underline">{{ __('store.legal.privacy_title') }}</a>
                        <a href="{{ route('store.refunds', ['locale' => $currentLocale]) }}" target="_blank" rel="noopener" class="link-info text-decoration-underline">{{ __('store.legal.refunds_title') }}</a>
                    </span>
                </label>
            </div>

            <button type="submit" id="vk-checkout-submit" class="btn vk-btn-primary btn-lg w-100">
                <i class="bi bi-shield-check me-2"></i>{{ __('store.checkout.submit_order') }}
            </button>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="vk-card p-4 sticky-lg-top" style="top: 84px;">
            <h2 class="h5 fw-bold mb-3">{{ __('store.checkout.summary') }}</h2>
            <div class="d-flex align-items-center gap-3 mb-3">
                @if($product->displayImageUrl())
                    <img src="{{ $product->displayImageUrl() }}" alt="{{ $product->t('name') }}" class="vk-cat-logo">
                @endif
                <div>
                    <div class="fw-semibold mb-1">{{ $product->t('name') }}</div>
                    <div class="small vk-text-muted vk-mono">{{ $product->region }} • {{ $product->sku }}</div>
                </div>
            </div>
            <hr class="border-secondary border-opacity-25">
            <div class="d-flex justify-content-between mb-2">
                <span class="vk-text-muted">{{ __('store.checkout.unit_price') }}</span>
                <span class="vk-mono">${{ number_format((float) $product->price_usd, 2) }} USD</span>
            </div>
            <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                <span>{{ __('store.checkout.total') }}</span>
                <span class="vk-price vk-mono"
                      id="vk-checkout-total"
                      data-unit-price="{{ number_format((float) $product->price_usd, 2, '.', '') }}">
                    ${{ number_format((float) $product->price_usd, 2) }} USD
                </span>
            </div>
            <div class="vk-security-node small vk-text-muted">
                <i class="bi bi-shield-lock me-1 text-info"></i>{{ __('store.checkout.security_note') }}
            </div>
        </div>
    </div>
</div>
@endsection
