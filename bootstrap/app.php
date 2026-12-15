<?php

use App\Exceptions\InsufficientSeatsException;
use App\Exceptions\InvalidStateTransitionException;
use App\Exceptions\TrunkCapacityExceededException;
use App\Exceptions\VehicleRequiredException;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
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
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('live/*') || $request->expectsJson(),
        );

        $exceptions->render(function (InsufficientSeatsException $e, Request $request) {
            if ($request->expectsJson() || ! $request->header('X-Inertia')) {
                return response()->json(['message' => $e->getMessage(), 'error' => $e->getMessage()], 409);
            }

            return back()->with('error', $e->getMessage());
        });

        $exceptions->render(function (VehicleRequiredException|TrunkCapacityExceededException $e, Request $request) {
            if ($request->expectsJson() || ! $request->header('X-Inertia')) {
                return response()->json(['message' => $e->getMessage(), 'error' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        });

        $exceptions->render(function (InvalidStateTransitionException $e, Request $request) {
            if ($request->expectsJson() || ! $request->header('X-Inertia')) {
                return response()->json(['message' => $e->getMessage(), 'error' => $e->getMessage()], 409);
            }

            return back()->with('error', $e->getMessage());
        });
    })->create();
