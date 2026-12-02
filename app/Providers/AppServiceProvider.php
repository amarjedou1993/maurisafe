<?php

namespace App\Providers;

use App\Enums\StaffRole;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Totp::class, fn () => new Totp(digits: 6, period: 30));
    }

    public function boot(): void
    {
        // Staff passwords: long, with letters and numbers.
        Password::defaults(fn () => Password::min(12)->letters()->mixedCase()->numbers());

        // Per-IP brake on sign-in forms, on top of the per-account lockout.
        RateLimiter::for('staff-login', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
        ]);

        Gate::define('view-audit-log', fn (User $user) => $user->role === StaffRole::SuperAdmin);

        View::composer('*', function ($view) {
            $locales = config('maurisafe.locales');
            $current = app()->getLocale();
            $view->with('locales', $locales)
                ->with('currentLocale', $current)
                ->with('dir', $locales[$current]['dir'] ?? 'ltr');
        });
    }
}
