@extends('layouts.store')

@section('title', __('store.account.title') . ' — ' . $brandName)
@section('robots_meta', 'noindex, nofollow')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h2 fw-bold mb-1">{{ __('store.account.title') }}</h1>
        <p class="vk-text-muted mb-0">{{ __('store.account.welcome', ['name' => $customer->name]) }}</p>
    </div>
    <a href="{{ route('store.catalog', ['locale' => $currentLocale]) }}" class="btn vk-btn-primary btn-sm">
        {{ __('store.nav.catalog') }}
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger small">{{ $errors->first() }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="vk-card p-3">
            <div class="small vk-text-muted">{{ __('store.account.orders_count') }}</div>
            <div class="fs-3 fw-bold">{{ $customer->orders_count }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="vk-card p-3">
            <div class="small vk-text-muted">{{ __('store.account.total_spent') }}</div>
            <div class="fs-3 fw-bold vk-price">${{ number_format((float) $customer->total_spent_usd, 2) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="vk-card p-3">
            <div class="small vk-text-muted">{{ __('store.checkout.email') }}</div>
            <div class="fs-6 fw-semibold">{{ $customer->email }}</div>
        </div>
    </div>
</div>

<div class="vk-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">{{ __('store.account.my_orders') }}</h2>
    @if($orders->isEmpty())
        <p class="vk-text-muted mb-0">{{ __('store.account.no_orders') }}</p>
    @else
        <div class="table-responsive">
            <table class="table table-dark table-borderless align-middle mb-0">
                <thead>
                    <tr class="border-bottom border-secondary">
                        <th>#</th>
                        <th>{{ __('store.order.status') }}</th>
                        <th>{{ __('store.checkout.total') }}</th>
                        <th>{{ __('store.order.created_at') }}</th>
                        <th class="text-end">{{ __('store.account.open_order') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td class="fw-semibold">{{ $order->order_number }}</td>
                            <td><span class="badge text-bg-{{ $order->status->color() }}">{{ $order->status->label() }}</span></td>
                            <td class="vk-price">${{ number_format((float) $order->total_usd, 2) }} USD</td>
                            <td class="small vk-text-muted">{{ $order->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('store.order.show', ['locale' => $currentLocale, 'orderNumber' => $order->order_number]) }}"
                                   class="btn btn-sm btn-outline-info">
                                    {{ __('store.account.open_order') }}
                                </a>
                                @if($order->status->isPaidState() && $order->status !== \App\Enums\OrderStatus::RefundPending && $order->refunds->isEmpty())
                                    <button type="button" class="btn btn-sm btn-outline-warning"
                                            data-bs-toggle="collapse" data-bs-target="#refundForm-{{ $order->id }}">
                                        {{ __('store.order.request_refund') }}
                                    </button>
                                    <div class="collapse mt-2 text-start" id="refundForm-{{ $order->id }}">
                                        <form method="POST" action="{{ route('store.account.refund', ['locale' => $currentLocale, 'orderNumber' => $order->order_number]) }}"
                                              class="d-flex gap-2">
                                            @csrf
                                            <input type="text" name="reason" class="form-control form-control-sm"
                                                   placeholder="{{ __('store.order.refund_reason') }}" required minlength="10">
                                            <button type="submit" class="btn btn-sm btn-warning">{{ __('store.order.request_refund') }}</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

<div class="vk-card p-4">
    <h2 class="h5 fw-bold mb-3">{{ __('store.account.my_tickets') }}</h2>
    @if($tickets->isEmpty())
        <p class="vk-text-muted mb-0">{{ __('store.account.no_tickets') }}</p>
    @else
        <div class="list-group list-group-flush">
            @foreach($tickets as $ticket)
                <div class="list-group-item bg-transparent text-light border-secondary px-0 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-semibold">{{ $ticket->ticket_number }}</span> — {{ $ticket->subject }}
                    </div>
                    <span class="badge text-bg-{{ $ticket->status->color() }}">{{ $ticket->status->label() }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
