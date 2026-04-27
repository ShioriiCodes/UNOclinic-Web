<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin'  => \App\Http\Middleware\AdminMiddleware::class,
            'staff'  => \App\Http\Middleware\StaffMiddleware::class,
            'client' => \App\Http\Middleware\ClientMiddleware::class,
            'active' => \App\Http\Middleware\EnsureActiveUser::class,
        ]);

        // Terminate sessions whose owners were suspended/archived while
        // signed in. Runs right after Laravel's `auth` has resolved the user.
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureActiveUser::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
