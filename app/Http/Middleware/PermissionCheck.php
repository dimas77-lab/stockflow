<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Step-01 stub: full RBAC behavior is implemented in STEP-05.
 * Registered now so bootstrap alias is stable for later steps.
 */
class PermissionCheck
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $rawRoute = $request->route()?->getName();

        if (! $rawRoute) {
            return $next($request);
        }

        // Normalize once so Web/API can share the same permission key later.
        Str::after($rawRoute, 'api.');

        return $next($request);
    }
}
