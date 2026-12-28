<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureStaffSecured;
use App\Http\Middleware\RecordPresence;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [AuthenticateSession::class, EnsureAccountActive::class, RecordPresence::class]);
        $middleware->alias(['staff' => EnsureStaffSecured::class, 'permission' => PermissionMiddleware::class]);
        $middleware->trustHosts();

        // No proxy is trusted unless listed explicitly; forwarding headers are otherwise ignored.
        if ($proxies = array_filter(explode(',', (string) env('TRUSTED_PROXIES', '')))) {
            $middleware->trustProxies(at: $proxies);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
