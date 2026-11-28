<?php

// All routes here are prefixed with /api/v1 (bootstrap/app.php).

use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Middleware\RequireFirstPartySession;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('register', [SessionController::class, 'register'])->middleware(['guest', 'throttle:auth', RequireFirstPartySession::class]);
        Route::post('login', [SessionController::class, 'login'])->middleware(['guest', 'throttle:login', RequireFirstPartySession::class]);
        Route::post('forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:auth');
        Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:auth');
        Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
            ->whereNumber('id')
            ->middleware(['signed', 'throttle:auth'])
            ->name('verification.verify');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('user', [SessionController::class, 'show']);
            Route::post('logout', [SessionController::class, 'logout'])->middleware(RequireFirstPartySession::class);
            Route::post('email/verification-notification', [EmailVerificationController::class, 'resend'])->middleware('throttle:auth');
        });
    });

    Route::post('contact', [ContactController::class, 'store'])
        ->middleware(['throttle:contact', RequireFirstPartySession::class]);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('favorites', [FavoriteController::class, 'index']);
        Route::put('favorites/{slug}', [FavoriteController::class, 'store'])->where('slug', '[a-z0-9-]{1,64}');
        Route::delete('favorites/{slug}', [FavoriteController::class, 'destroy'])->where('slug', '[a-z0-9-]{1,64}');

        Route::middleware('can:admin')->prefix('admin')->group(function () {
            Route::get('stats', [DashboardController::class, 'stats']);
            Route::get('users', [AdminUserController::class, 'index']);
            Route::get('users/{id}', [AdminUserController::class, 'show'])->whereNumber('id');
            Route::delete('users/{id}', [AdminUserController::class, 'destroy'])->whereNumber('id');
            Route::get('messages', [DashboardController::class, 'messages']);
            Route::patch('messages/{id}', [DashboardController::class, 'updateMessage'])->whereNumber('id');
            Route::delete('messages/{id}', [DashboardController::class, 'destroyMessage'])->whereNumber('id');
            Route::get('audit', [DashboardController::class, 'audit']);
        });
    });
});
