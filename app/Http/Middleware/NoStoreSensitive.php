<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces Tier 1 security policy on critical routes (payments, financials,
 * authentication, OTP, SMS dispatch):
 * - Prevents browser, proxy, and Service Worker caching (`no-store`).
 * - Signals `X-Offline-Policy: network-only` to the client / Service Worker.
 */
class NoStoreSensitive
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Offline-Policy', 'network-only');

        return $response;
    }
}
