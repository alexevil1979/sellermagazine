<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('admin.require_2fa', true)) {
            return $next($request);
        }

        $user = auth()->user();
        if (! ($user instanceof User)) {
            return $next($request);
        }

        if ($request->routeIs('admin.2fa.*', 'filament.admin.auth.logout')) {
            return $next($request);
        }

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.2fa.setup');
        }

        if (! $request->session()->get('admin_2fa_verified', false)) {
            return redirect()->route('admin.2fa.challenge');
        }

        return $next($request);
    }
}
