<?php

namespace App\Providers;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Behind a host's HTTPS proxy PHP may see plain http; keep generated links on https.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        Paginator::defaultView('partials.pagination');

        // Gates for modules that are not tied to a single model.
        Gate::define('access-admin', fn (User $user) => $user->isStaff() && $user->is_active);
        Gate::define('manage-settings', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage-staff', fn (User $user) => $user->isSuperAdmin());
        Gate::define('moderate-community', fn (User $user) => $user->isStaff());

        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        RateLimiter::for('community', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        View::composer('*', function ($view) {
            static $settings = null;
            $settings ??= SiteSetting::allValues();
            $view->with('site', $settings);
        });
    }
}
