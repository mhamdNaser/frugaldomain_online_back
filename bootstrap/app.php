<?php

use App\Exceptions\ApiErrorRenderer;
use App\Exceptions\ApiException;
use App\Http\Middleware\ApiHeaders;
use App\Http\Middleware\EnsureJsonBody;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi(); // Sanctum SPA cookie sessions + CSRF for first-party requests
        $middleware->append(ApiHeaders::class);
        $middleware->api(prepend: [EnsureJsonBody::class]);
        // The API never redirects: `guest` on a signed-in session is a 409, `auth` without one a 401.
        $middleware->redirectUsersTo(function (Request $request) {
            if ($request->is('api/*')) {
                throw new ApiException(409, 'already_authenticated', 'You are already signed in.');
            }

            return '/';
        });
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(new ApiErrorRenderer);
    })->create();
