<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminIpWhitelistMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $whitelist = (array) config('admin.ip_whitelist', []);

        if ($whitelist !== [] && ! in_array($request->ip(), $whitelist, true)) {
            abort(403, 'Access denied from this IP address.');
        }

        return $next($request);
    }
}
