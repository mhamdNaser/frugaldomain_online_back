<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session-creating endpoints (login/register/logout) only work for our own frontend origin
 * (Sanctum starts a session only for SANCTUM_STATEFUL_DOMAINS). Anything else, including
 * cross-site login CSRF and non-browser scripts, gets a clean 403 instead of a 500.
 */
class RequireFirstPartySession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            throw new ApiException(403, 'origin_not_allowed', 'Requests must come from the Frugal Domain website.');
        }

        return $next($request);
    }
}
