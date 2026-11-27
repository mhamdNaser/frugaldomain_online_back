<?php

use App\Exceptions\ApiErrorRenderer;
use App\Http\Middleware\ApiHeaders;
use App\Http\Middleware\EnsureJsonBody;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(new ApiErrorRenderer);
    })->create();
