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
    ->withCommands([\App\Console\Commands\DispatchFollowUpReminders::class])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: ['gateway/razorpay/*']);
        $middleware->alias([
            'organization.permission' => \App\Http\Middleware\EnsureOrganizationPermission::class,
            'workspace.role' => \App\Http\Middleware\EnsureWorkspaceRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
