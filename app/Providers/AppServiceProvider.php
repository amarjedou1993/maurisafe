<?php

namespace App\Providers;

use App\Enums\StaffRole;
use App\Models\ContactMessage;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\ExamPaper;
use App\Models\ExamSession;
use App\Models\Registration;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // On the server, always build https:// links when APP_URL is https, even if the host
        // ends HTTPS in front of PHP (shared hosting often does), so cookies and forms stay secure.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Staff passwords: long, with letters and numbers.
        Password::defaults(fn () => Password::min(12)->letters()->mixedCase()->numbers());

        // Per-IP brake on sign-in forms, on top of the per-account lockout.
        RateLimiter::for('staff-login', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
        ]);

        // Private preview password page: its own brake, so typos there never use up staff sign-in tries.
        RateLimiter::for('preview-password', fn (Request $request) => [
            Limit::perMinute(10)->by('preview:'.$request->ip()),
        ]);

        // Public forms (reserve a seat, contact): stop floods from one address.
        RateLimiter::for('public-forms', fn (Request $request) => [
            Limit::perMinute(5)->by('ip:'.$request->ip()),
            Limit::perDay(40)->by('day:'.$request->ip()),
        ]);

        Gate::define('view-audit-log', fn (User $user) => $user->role === StaffRole::SuperAdmin);
        Gate::define('manage-staff', fn (User $user) => $user->role === StaffRole::SuperAdmin);

        // {member} in /admin/staff/{member} is a staff account.
        Route::model('member', User::class);
        Route::model('session', CourseSession::class);
        Route::model('registration', Registration::class);
        Route::model('message', ContactMessage::class);
        Route::model('trainee', Trainee::class);         // by ulid
        Route::model('exam', ExamSession::class);
        Route::model('attempt', ExamAttempt::class);     // by ulid
        Route::model('paper', ExamPaper::class);         // by ulid
        Route::model('enrollment', Enrollment::class);

        View::composer('*', function ($view) {
            $locales = config('maurisafe.locales');
            $current = app()->getLocale();
            $view->with('locales', $locales)
                ->with('currentLocale', $current)
                ->with('dir', $locales[$current]['dir'] ?? 'ltr');
        });

        // Public pages: the same page in every language, for the language switch and hreflang.
        View::composer('layouts.site', function ($view) {
            $route = request()->route();
            $alternates = [];
            if ($route && preg_match('/^site\.[a-z]{2}\.(.+)$/', (string) $route->getName(), $m)) {
                $params = collect($route->parameters())
                    ->map(fn ($value) => $value instanceof Model ? $value->getRouteKey() : $value)
                    ->all();
                foreach (array_keys(config('maurisafe.locales')) as $code) {
                    $alternates[$code] = localized_route($m[1], $params, $code);
                }
            }
            $view->with('alternates', $alternates);
        });
    }
}
