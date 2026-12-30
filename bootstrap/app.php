<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureDemoGateVerified;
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
        $middleware->appendToGroup('web', \App\Http\Middleware\RestrictDemo::class);
        $middleware->appendToPriorityList(\Illuminate\Session\Middleware\StartSession::class, \App\Http\Middleware\RestrictDemo::class);
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
        $middleware->appendToGroup('web', EnsureDemoGateVerified::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
