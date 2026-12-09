<?php

namespace App\Providers;

use App\Enums\Portal;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request: its in-memory memo must not outlive it.
        $this->app->scoped(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production: fail loudly on lazy loading (N+1), on writes to
        // non-fillable attributes and on reads of attributes that were not selected.
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('pagination.full');
        Paginator::defaultSimpleView('pagination.simple');

        Password::defaults(fn (): Password => Password::min(8)->letters()->numbers());

        // Screens shared by both portals need to know which one they are in.
        View::composer(['auth.*', 'shared.*'], function (ViewContract $view): void {
            $view->with('portal', Portal::fromRequest($this->app->make('request')));
        });

        $this->configureRateLimiting();
    }

    /**
     * Named limiters referenced by the route files (docs/10-SECURITY.md).
     */
    private function configureRateLimiting(): void
    {
        $perUser = fn (Request $request): string => (string) ($request->user()?->getKey() ?? $request->ip());

        // Credential endpoints are limited per address *and* per targeted
        // account, which blunts both password spraying and brute force.
        $credentials = fn (int $perMinute) => fn (Request $request): array => [
            Limit::perMinute($perMinute * 4)->by('ip:'.$request->ip()),
            Limit::perMinute($perMinute)->by('account:'.mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
        ];

        RateLimiter::for('login', $credentials(5));
        RateLimiter::for('password-reset', $credentials(3));
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));

        // Guests are keyed by address; mobile carriers put many buyers behind
        // one address, hence the larger allowance.
        RateLimiter::for('api', fn (Request $request) => $request->user()
            ? Limit::perMinute(120)->by('user:'.$request->user()->getKey())
            : Limit::perMinute(300)->by('ip:'.$request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by($perUser($request)));
        RateLimiter::for('support', fn (Request $request) => Limit::perHour(20)->by($perUser($request)));
        RateLimiter::for('application', fn (Request $request) => Limit::perHour(5)->by($perUser($request)));
        RateLimiter::for('taxonomy', fn (Request $request) => Limit::perHour(60)->by($perUser($request)));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(30)->by($perUser($request)));
    }
}
