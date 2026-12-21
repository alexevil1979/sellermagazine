<?php

use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeadersMiddleware::class);

        $middleware->alias([
            'set-locale' => SetLocale::class,
            'telegram.webapp' => \App\Http\Middleware\VerifyTelegramWebApp::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            $locale = $request->route('locale');
            if (is_string($locale) && array_key_exists($locale, config('store.locales', []))) {
                return route('store.login', ['locale' => $locale]);
            }

            return '/' . config('admin.path', 'admin') . '/login';
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
