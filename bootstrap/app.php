<?php

use App\Exceptions\BusinessException;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTestingApi;
use App\Http\Middleware\SimulateLatency;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Lets the browser UI call /api/* with its session cookie (Sanctum SPA auth),
        // while API clients (Playwright request context, Postman) use Bearer tokens.
        $middleware->statefulApi();

        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureActiveUser::class,
            'testing' => EnsureTestingApi::class,
        ]);

        // Opt-in server latency for timeout practice (no-op unless the testing API is enabled).
        $middleware->appendToGroup('api', SimulateLatency::class);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');

        // Hostinger / proxies
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Business rule violations are expected outcomes, not errors.
        $exceptions->dontReport(BusinessException::class);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.', 'error_code' => 'UNAUTHENTICATED'], 401);
            }
        });
    })->create();
