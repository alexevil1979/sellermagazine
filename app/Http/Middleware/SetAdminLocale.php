<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = array_keys((array) config('admin.locales', ['ru' => 'RU', 'en' => 'EN']));
        $default = (string) config('admin.default_locale', 'ru');
        if (! in_array($default, $allowed, true)) {
            $default = 'ru';
        }

        $candidate = $request->hasSession() ? $request->session()->get('admin_locale') : null;
        if (! is_string($candidate) || ! in_array($candidate, $allowed, true)) {
            $cookieLocale = $request->cookie('admin_locale');
            $candidate = is_string($cookieLocale) && in_array($cookieLocale, $allowed, true)
                ? $cookieLocale
                : $default;
        }

        App::setLocale($candidate);
        Carbon::setLocale($candidate);

        return $next($request);
    }
}
