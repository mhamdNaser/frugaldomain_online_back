<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Request bodies must be JSON; rejects form posts (a classic CSRF/parameter-pollution vector). */
class EnsureJsonBody
{
    public function handle(Request $request, Closure $next): Response
    {
        $hasBody = $request->getContent() !== '';
        if ($hasBody && ! $request->isJson()) {
            throw new ApiException(415, 'unsupported_media_type', 'Send JSON (Content-Type: application/json).');
        }

        return $next($request);
    }
}
