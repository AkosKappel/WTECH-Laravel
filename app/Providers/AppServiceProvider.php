<?php

namespace App\Providers;

use App\Support\Cart;
use App\Support\TranslationOverrideLoader;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Cart::class);

        // translations edited in the admin zone override resources/lang/*.json
        $this->app->extend('translation.loader', fn ($loader) => new TranslationOverrideLoader($loader));
    }

    public function boot(): void
    {
        // behind a TLS-terminating proxy the app itself only sees plain HTTP
        if (str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
            // absolute links (password resets) always use APP_URL's host, never a forwarded one
            URL::forceRootUrl(config('app.url'));
        }

        // product URLs are "<id>-<slug>", e.g. /smartphones/24-apple-iphone-15-pro-256gb; anything
        // else (e.g. /smartphones/abc) falls through to the smart 404
        Route::pattern('smartphone', '[0-9]+(-[a-z0-9-]*)?');
        // short enough for a bigint column, so a made-up number is a 404 and not a database error
        Route::patterns(array_fill_keys(['order', 'review', 'code'], '[0-9]{1,18}'));

        // the framework accepts any integer as ?page=, and the row offset of a huge one overflows
        Paginator::currentPageResolver(fn ($name = 'page') => filter_var(request()->input($name), FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1_000_000]]) ?: 1);

        // a guest order may have the same e-mail as an account: logins and password resets mean the account
        Auth::provider('accounts-first', fn ($app, array $config) => (new EloquentUserProvider($app['hash'], $config['model']))
            ->withQuery(fn ($query) => $query->orderByRaw('password is null')));

        Gate::define('isAdmin', fn ($user) => $user->isAdmin());
        // the product part of the admin zone, which demo admins may use too
        Gate::define('adminZone', fn ($user) => $user->isAdmin() || $user->isDemoAdmin());

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // Per visitor IP, which nginx takes from the Cloudflare Tunnel's X-Forwarded-For.
        // Password guessing: login, password reset and confirmation, password change.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Creating accounts and sending password-reset e-mails.
        RateLimiter::for('signup', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        // Everything else that writes: cart, checkout, profile, language and demo notice.
        RateLimiter::for('shop', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // new demo admin accounts per visitor
        RateLimiter::for('demo-admin', fn (Request $request) => Limit::perHour(5)->by($request->ip()));

        // product saves by demo admins (uploads included); the real admin is not limited
        RateLimiter::for('demo-admin-writes', fn (Request $request) => $request->user()?->isDemoAdmin()
            ? Limit::perHour(20)->by('demo-admin:'.$request->user()->id)
            : Limit::none());

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
    }
}
