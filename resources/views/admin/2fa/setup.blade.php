<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#050508">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>Admin 2FA Setup</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-dark text-light d-flex align-items-center min-vh-100 py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card bg-black border-secondary shadow p-4">
                <h1 class="h4 fw-bold text-info mb-2">{{ __('admin.two_factor.setup_title') }}</h1>
                <p class="small text-secondary mb-3">
                    Two-factor authentication is mandatory for all staff accounts ({{ $user->email }}). Scan this QR code with Google Authenticator or Authy.
                </p>

                <div class="bg-white p-3 rounded text-center mb-3">
                    {!! $qrSvg !!}
                </div>

                <div class="small text-secondary mb-3">
                    Manual Secret Key: <code class="text-info user-select-all">{{ $secret }}</code>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger small">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.2fa.setup.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">{{ __('admin.two_factor.code_label') }}</label>
                        <input type="text" name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-info fw-bold w-100">{{ __('admin.two_factor.enable_btn') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
