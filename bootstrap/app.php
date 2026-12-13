<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\NormalizeDigits;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TeamSessionLimits;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only when another proxy stands in front of this server (docs/deploy.md).
        $proxies = (string) env('TRUSTED_PROXIES', '');
        if ($proxies !== '') {
            // X-Forwarded-Prefix is left out: the app is never under a path prefix, and
            // a forged one reaches generated links (GHSA advisories before 13.46).
            $middleware->trustProxies(
                at: $proxies === '*' ? '*' : explode(',', $proxies),
                headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
            );
        }

        // Headers on every response, error pages and /up included (review of #4).
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            NormalizeDigits::class,
            EnsureActiveUser::class,
            TeamSessionLimits::class,
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
