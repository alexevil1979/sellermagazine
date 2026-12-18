@extends('layouts.store')

@section('title', __('store.auth.register_title') . ' — ' . $brandName)
@section('robots_meta', 'noindex, nofollow')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="vk-card p-4">
            <h1 class="h3 fw-bold mb-4">{{ __('store.auth.register_title') }}</h1>

            @if($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('store.register.submit', ['locale' => $currentLocale]) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">{{ __('store.checkout.name') }}</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('store.checkout.email') }}</label>
                    <input type="email" name="email" class="form-control" required value="{{ old('email') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('store.checkout.telegram') }}</label>
                    <input type="text" name="telegram" class="form-control" placeholder="@username" value="{{ old('telegram') }}">
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('store.auth.password') }}</label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('store.auth.password_confirm') }}</label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="8">
                    </div>
                </div>
                <button type="submit" class="btn vk-btn-primary w-100 mb-3">{{ __('store.nav.register') }}</button>
            </form>

            <div class="small vk-text-muted text-center">
                {{ __('store.auth.have_account') }}
                <a href="{{ route('store.login', ['locale' => $currentLocale]) }}">{{ __('store.nav.login') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
