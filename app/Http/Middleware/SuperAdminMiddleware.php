<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the platform area (/platform), which works across all schools.
 * School users (any user_type, including a school's own admin) get a 404,
 * so the area isn't advertised to tenants.
 */
class SuperAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect('/login')->with('error', 'Please log in to access this page.');
        }

        abort_unless(Auth::user()->isSuperAdmin(), 404);

        return $next($request);
    }
}
