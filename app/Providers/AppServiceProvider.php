<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Surface N+1 queries and silently dropped attributes during development and tests.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->getAuthIdentifier() ?? $r->ip()));
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(Str::lower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('contact', fn (Request $r) => Limit::perMinutes(10, 3)->by($r->ip()));
        RateLimiter::for('auth', fn (Request $r) => Limit::perMinute(6)->by($r->ip()));

        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // Reset links open the SPA page in the user's language; the SPA posts the token back to the API.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => url(
            "/{$user->locale}/account/reset-password?".http_build_query(['token' => $token, 'email' => $user->email])
        ));

        $userId = fn (mixed $user) => $user instanceof User ? $user->id : null;
        Event::listen(Registered::class, fn (Registered $e) => AuditLog::record('register', $userId($e->user)));
        Event::listen(Login::class, fn (Login $e) => AuditLog::record('login', $userId($e->user)));
        Event::listen(Failed::class, fn (Failed $e) => AuditLog::record('login_failed', $userId($e->user)));
        Event::listen(Logout::class, fn (Logout $e) => AuditLog::record('logout', $userId($e->user)));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => AuditLog::record('password_reset', $userId($e->user)));
    }
}
