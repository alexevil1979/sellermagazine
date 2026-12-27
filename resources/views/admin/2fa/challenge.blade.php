<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#050508">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>Admin 2FA Verification</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-dark text-light d-flex align-items-center min-vh-100 py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card bg-black border-secondary shadow p-4">
                <h1 class="h4 fw-bold text-info mb-2">{{ __('admin.two_factor.challenge_title') }}</h1>
                <p class="small text-secondary mb-3">
                    Enter the 6-digit code from your authenticator app or a one-time recovery code for {{ $user->email }}.
                </p>

                @if($errors->any())
                    <div class="alert alert-danger small">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.2fa.challenge.verify') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">{{ __('admin.two_factor.code_label') }}</label>
                        <input type="text" name="code" class="form-control" autocomplete="one-time-code" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-info fw-bold w-100">{{ __('admin.two_factor.verify_btn') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
