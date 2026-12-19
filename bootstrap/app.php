<?php

use App\Http\Middleware\DetectThreats;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAccountIsUsable;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\IgnoreArrayFilters;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Ganti password membuat sesi di perangkat lain otomatis keluar.
        $middleware->authenticateSessions();
        $middleware->web(append: [SecurityHeaders::class, IgnoreArrayFilters::class, EnsureAccountIsUsable::class]);
        $middleware->append(DetectThreats::class);
        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'role' => EnsureRole::class,
            'permission' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
