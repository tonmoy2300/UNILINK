<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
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
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->appendToGroup('web', [
            EnsureAccountIsActive::class,
        ]);

        // Railway (like Heroku/Render) terminates TLS at its edge and forwards
        // requests to the container over plain HTTP, setting X-Forwarded-Proto
        // to tell us the original scheme was https. Without trusting that
        // header, Laravel thinks every request is http and generates asset
        // URLs (@vite, asset()) with http://, which browsers block as mixed
        // content on an https page. The edge IP isn't fixed, so trust '*'.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
