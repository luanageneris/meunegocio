<?php

use App\Http\Middleware\DetectSensitiveFileProbes;
use App\Http\Middleware\EnsureCompanyIsolation;
use App\Http\Middleware\EnsureMasterAdminAccess;
use App\Http\Middleware\EnsureSessionIsActive;
use App\Http\Middleware\EnsureUserIsRoot;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogoutBeforePasswordReset;
use App\Http\Middleware\PreventAuthenticatedPageCache;
use App\Http\Middleware\RecordDeniedAccess;
use App\Http\Middleware\SetSecurityHeaders;
use App\Http\Middleware\TrackChanges;
use App\Http\Middleware\TranslateApiErrorMessages;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(DetectSensitiveFileProbes::class);
        $middleware->statefulApi();
        $middleware->append(RecordDeniedAccess::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            EnsureSessionIsActive::class,
            HandleAppearance::class,
            LogoutBeforePasswordReset::class,
            AuthenticateSession::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetSecurityHeaders::class,
        ]);

        $middleware->api(append: [
            EnsureSessionIsActive::class,
            TranslateApiErrorMessages::class,
            SetSecurityHeaders::class,
        ]);

        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            EnsureSessionIsActive::class,
        );

        $middleware->alias([
            'root' => EnsureUserIsRoot::class,
            'master.admin' => EnsureMasterAdminAccess::class,
            'company.isolation' => EnsureCompanyIsolation::class,
            'track.changes' => TrackChanges::class,
            'prevent.auth.cache' => PreventAuthenticatedPageCache::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
