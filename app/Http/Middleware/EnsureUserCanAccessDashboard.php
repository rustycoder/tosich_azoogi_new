<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanAccessDashboard
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->canAccessDashboard()) {
            return $next($request);
        }

        abort(403);
    }
}
