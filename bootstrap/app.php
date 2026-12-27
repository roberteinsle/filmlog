<?php

use App\Http\Middleware\EnsureLoginIsFresh;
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
        // Coolify-Proxy (Traefik/Caddy) terminiert TLS vor dem Container. X-Forwarded-Host und -Prefix
        // zählen bewusst nicht: Sonst könnte ein Fremder den Login-Link in der Mail auf seinen Host umlenken.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Plex schickt Webhooks ohne CSRF-Token; abgesichert über das geheime Pfad-Token.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        $middleware->alias([
            'login.fresh' => EnsureLoginIsFresh::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
