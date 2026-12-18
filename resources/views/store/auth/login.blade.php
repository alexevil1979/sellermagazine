@extends('layouts.store')

@section('title', __('store.auth.login_title') . ' — ' . $brandName)
@section('robots_meta', 'noindex, nofollow')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="vk-card p-4">
            <h1 class="h3 fw-bold mb-4">{{ __('store.auth.login_title') }}</h1>

            @if($errors->any())
                <div class="alert alert-danger small">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('store.login.submit', ['locale' => $currentLocale]) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">{{ __('store.checkout.email') }}</label>
                    <input type="email" name="email" class="form-control" required value="{{ old('email') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('store.auth.password') }}</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
                    <label class="form-check-label small" for="rememberMe">{{ __('store.auth.remember_me') }}</label>
                </div>
                <button type="submit" class="btn vk-btn-primary w-100 mb-3">{{ __('store.nav.login') }}</button>
            </form>

            <div class="small vk-text-muted text-center">
                {{ __('store.auth.no_account') }}
                <a href="{{ route('store.register', ['locale' => $currentLocale]) }}">{{ __('store.nav.register') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
