@extends('layouts.store')

@section('title', __('store.order.details_title', ['number' => $order->order_number]) . ' — ' . $brandName)
@section('robots_meta', 'noindex, nofollow')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h2 fw-bold mb-1">{{ __('store.order.details_title', ['number' => $order->order_number]) }}</h1>
        <div class="small vk-text-muted">{{ __('store.order.created_at') }}: {{ $order->created_at?->format('Y-m-d H:i:s') }} UTC</div>
    </div>
    @if($accessToken)
        <button id="vk-refresh-order-btn"
                type="button"
                data-endpoint="{{ route('api.v1.orders.status', ['orderNumber' => $order->order_number, 'token' => $accessToken]) }}"
                class="btn btn-sm btn-outline-info">
            <i class="bi bi-arrow-clockwise me-1"></i>{{ __('store.order.refresh_status') }}
        </button>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="vk-card p-3">
            <div class="small vk-text-muted">{{ __('store.order.status') }}</div>
            <div id="vk-live-order-status" class="fs-5 fw-bold text-info">{{ $order->status->label() }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="vk-card p-3">
            <div class="small vk-text-muted">{{ __('store.order.payment_status') }}</div>
            <div id="vk-live-payment-status" class="fs-5 fw-bold">{{ $order->payment_status->label() }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="vk-card p-3">
            <div class="small vk-text-muted">{{ __('store.order.delivery_status') }}</div>
            <div id="vk-live-delivery-status" class="fs-5 fw-bold">{{ $order->delivery_status->label() }}</div>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger mb-4">{{ $errors->first() }}</div>
@endif

@if(in_array($order->status, [\App\Enums\OrderStatus::New, \App\Enums\OrderStatus::PendingPayment, \App\Enums\OrderStatus::PaymentFailed], true))
    <div class="vk-card p-4 mb-4 border-info border-opacity-50">
        @php
            $offers = $paymentOffers ?? [];
        @endphp
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1">{{ __('store.checkout.title') }}</h2>
                <p class="small vk-text-muted mb-0">{{ __('store.order.payment_pending_notice') }}</p>
            </div>
            <div class="fs-5 fw-bold vk-price">${{ number_format((float) $order->total_usd, 2) }} USD</div>
        </div>

        @if(count($offers) === 0)
            <div class="alert alert-warning mb-0 small">Payment gateways are temporarily unavailable. Please contact support.</div>
        @else
            <form method="POST" action="{{ route('store.order.pay', ['locale' => $currentLocale, 'orderNumber' => $order->order_number]) }}">
                @csrf
                @if($accessToken)
                    <input type="hidden" name="token" value="{{ $accessToken }}">
                @endif

                @if(count($offers) === 1)
                    <input type="hidden" name="gateway" value="{{ $offers[0]->code }}">
                    <button type="submit" class="btn vk-btn-primary">
                        <i class="bi bi-wallet2 me-2"></i>Pay ${{ number_format((float) $order->total_usd, 2) }} USD via {{ $offers[0]->label }}
                    </button>
                @else
                    <div class="row g-2 mb-3">
                        @foreach($offers as $idx => $offer)
                            <div class="col-md-6">
                                <label class="d-flex align-items-center gap-2 p-3 rounded border border-secondary border-opacity-50 w-100" style="cursor:pointer;">
                                    <input class="form-check-input mt-0" type="radio" name="gateway" value="{{ $offer->code }}" @checked($idx === 0) required>
                                    <span class="flex-grow-1">
                                        <span class="fw-semibold d-block">{{ $offer->label }}</span>
                                        @if($offer->extraCommissionPercent > 0)
                                            <span class="small vk-text-muted">+{{ number_format($offer->extraCommissionPercent, 2) }}% fee</span>
                                        @endif
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn vk-btn-primary">
                        <i class="bi bi-wallet2 me-2"></i>Pay ${{ number_format((float) $order->total_usd, 2) }} USD
                    </button>
                @endif
            </form>
        @endif
    </div>
@endif

<div class="vk-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">{{ __('store.order.delivered_codes') }}</h2>
    @if(count($deliveredCodes) > 0)
        <div class="d-grid gap-3">
            @foreach($deliveredCodes as $delivered)
                <div class="vk-code-box p-3" dir="ltr">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div>
                            <strong class="text-light">{{ $delivered['product_name'] }}</strong>
                            <span class="badge vk-badge-region ms-2">{{ $delivered['region'] }}</span>
                        </div>
                        <button type="button"
                                class="btn btn-sm btn-outline-info"
                                data-copy-code="{{ $delivered['code'] }}"
                                data-copied-label="{{ __('store.order.copied') }}">
                            {{ __('store.order.copy_code') }}
                        </button>
                    </div>
                    <div class="fs-5 fw-bold user-select-all">{{ $delivered['code'] }}</div>
                    @if(!empty($delivered['instructions']))
                        <div class="small vk-text-muted mt-2">{{ $delivered['instructions'] }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <p class="vk-text-muted mb-0">{{ __('store.order.no_codes_yet') }}</p>
    @endif
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="vk-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">{{ __('store.order.items') }}</h2>
            <div class="table-responsive">
                <table class="table table-dark table-borderless align-middle mb-0">
                    <thead>
                        <tr class="border-bottom border-secondary">
                            <th>{{ __('store.order.items') }}</th>
                            <th>{{ __('store.product.region') }}</th>
                            <th>{{ __('store.checkout.quantity') }}</th>
                            <th class="text-end">{{ __('store.checkout.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->t('product_name_snapshot', $currentLocale) }}</div>
                                    <div class="small vk-text-muted">{{ $item->sku_snapshot }}</div>
                                </td>
                                <td>{{ $item->region_snapshot }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td class="text-end vk-price">${{ number_format((float) $item->total_price_usd, 2) }} USD</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="vk-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">{{ __('store.order.history') }}</h2>
            <ul class="list-unstyled small d-grid gap-2 mb-0">
                @foreach($order->statusHistories as $entry)
                    <li class="border-start border-info ps-3">
                        <div class="fw-semibold">{{ strtoupper($entry->to_status) }}</div>
                        <div class="vk-text-muted">{{ $entry->created_at?->format('Y-m-d H:i:s') }}</div>
                        @if($entry->comment)
                            <div class="vk-text-muted">{{ $entry->comment }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
