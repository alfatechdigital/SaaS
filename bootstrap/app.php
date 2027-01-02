<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResetTenantContext;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetTeamUrlDefaults;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Provider callbacks: no session, no CSRF token, no Inertia props.
            // Each route authenticates itself (verify token / signature).
            Route::prefix('webhooks')->group(base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // `locale` is a guest UI preference, like the theme: nothing sensitive,
        // and the client sets it through the language switcher (Tahap B7).
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'locale']);

        // Runs before anything else so a singleton tenant context never survives
        // from the previous request in a long-lived process.
        $middleware->prepend(ResetTenantContext::class);

        $middleware->web(append: [
            // First in the group: every surface (tenant, public, guest) picks
            // its locale before anything else renders copy (ADR-18).
            SetLocale::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetTeamUrlDefaults::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
