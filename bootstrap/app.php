<?php

declare(strict_types=1);

use App\Domain\Accounting\Exceptions\ClosedPeriodException;
use App\Domain\Accounting\Exceptions\InvalidCoaAccountException;
use App\Domain\Accounting\Exceptions\UnbalancedJournalException;
use App\Http\Middleware\CheckBranchPermission;
use App\Http\Middleware\EnforceSessionIdleTimeout;
use App\Http\Middleware\EnsureActiveBranchSelected;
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
            'branch.selected' => EnsureActiveBranchSelected::class,
            'branch.permission' => CheckBranchPermission::class,
            'session.idle' => EnforceSessionIdleTimeout::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ClosedPeriodException|UnbalancedJournalException|InvalidCoaAccountException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'context' => $e->context()], 422);
            }
        });
    })->create();
