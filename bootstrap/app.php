<?php

use App\Exceptions\Handler;
use App\Http\Middleware\LocalizeUrl;
use App\Http\Middleware\RecordPageView;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Middleware\ValidatePathEncoding;
use Illuminate\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        then: function () {
            // Uptime checks: outside the web group, so no session or cookie per check.
            // 200 when the database answers, 503 otherwise; reveals nothing else.
            Route::get('/up', function () {
                try {
                    DB::select('select 1');
                } catch (Throwable) {
                    return response()->json(['status' => 'error'], 503);
                }

                return response()->json(['status' => 'ok']);
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // The web server is only published on a private interface, so whatever connects
        // to it directly is our own reverse proxy (the Cloudflare Tunnel connector). X-Forwarded-For
        // is left out: nginx already sets REMOTE_ADDR to the address the proxy appended, and
        // reading the header again would accept the one before it, which the visitor can invent.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO);

        // Laravel's default stack plus the language prefix, without HandleCors: the API has never sent CORS headers
        $middleware->use([
            ValidatePathEncoding::class,
            InvokeDeferredCallbacks::class,
            TrustProxies::class,
            LocalizeUrl::class,
            PreventRequestsDuringMaintenance::class,
            ValidatePostSize::class,
            TrimStrings::class,
            ConvertEmptyStringsToNull::class,
        ]);

        $middleware->encryptCookies(except: [
            // only ever "1"; set from JavaScript when the demo notice is closed
            'demo_notice_dismissed',
            // maintenance bypass for the admin who turned maintenance on; read before this middleware runs
            'laravel_maintenance',
        ]);

        $middleware->group('web', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            // early, so errors from the middleware below (404 for a missing product, 419) are translated too
            SetLocale::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
            // a new password ends the account's sessions on other devices
            AuthenticateSession::class,
            SubstituteBindings::class,
            RecordPageView::class,
        ]);

        $middleware->group('api', [
            'throttle:api',
            SubstituteBindings::class,
        ]);

        $middleware->redirectUsersTo('/');
    })
    ->create();

// the shop's error pages with a reference and admin diagnostics; bound here because
// withSingletons() registers too late for errors thrown while the app boots
$app->singleton(ExceptionHandler::class, Handler::class);

return $app;
