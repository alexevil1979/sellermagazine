@extends('layouts.store')

@section('title', __('store.support.title') . ' — ' . $brandName)

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <h1 class="h2 fw-bold mb-2">{{ __('store.support.title') }}</h1>
        <p class="vk-text-muted mb-4">{{ __('store.support.subtitle') }}</p>

        <form method="POST" action="{{ route('store.contacts.store', ['locale' => $currentLocale]) }}" class="vk-card p-4">
            @csrf
            <input type="hidden" name="_vk_ts" value="{{ $formToken ?? '' }}">
            <div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                <label for="vk_website_hp">Website</label>
                <input type="text" id="vk_website_hp" name="website" value="" tabindex="-1" autocomplete="off">
            </div>

            @if($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('store.checkout.email') }}</label>
                    <input type="email" name="email" class="form-control" required
                           value="{{ old('email', $customer?->email) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('store.checkout.telegram') }}</label>
                    <input type="text" name="telegram" class="form-control" placeholder="@username"
                           value="{{ old('telegram', $customer?->telegram) }}">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('store.support.order_number_optional') }}</label>
                <input type="text" name="order_number" class="form-control" placeholder="ORD-..."
                       value="{{ old('order_number') }}">
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('store.support.subject') }}</label>
                <input type="text" name="subject" class="form-control" required value="{{ old('subject') }}">
            </div>

            <div class="mb-4">
                <label class="form-label">{{ __('store.support.message') }}</label>
                <textarea name="message" rows="4" class="form-control" required minlength="10">{{ old('message') }}</textarea>
            </div>

            <button type="submit" class="btn vk-btn-primary w-100">{{ __('store.support.send_ticket') }}</button>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="vk-card p-4">
            <h2 class="h5 fw-bold mb-3">{{ __('store.footer.support') }}</h2>
            <ul class="list-unstyled d-grid gap-3 vk-text-muted mb-0">
                <li><i class="bi bi-envelope text-info me-2"></i><a href="mailto:{{ $supportEmail }}" class="link-light text-decoration-none">{{ $supportEmail }}</a></li>
                <li><i class="bi bi-telegram text-info me-2"></i><a href="https://t.me/{{ ltrim($supportTelegram, '@') }}" target="_blank" rel="noopener" class="link-light text-decoration-none">{{ $supportTelegram }}</a></li>
                <li class="small">{{ __('store.footer.disclaimer') }}</li>
            </ul>
        </div>
    </div>
</div>
@endsection
