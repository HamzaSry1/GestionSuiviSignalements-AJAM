<?php

use App\Http\Middleware\EnsureUserIsApproved;
use App\Http\Middleware\RecordRequestMetrics;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Services\MonitoringRecorder;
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
        // Lets the Blade pages call /api/* with the session cookie (Sanctum SPA auth).
        $middleware->statefulApi();

        $middleware->web(append: [SetLocale::class, SecurityHeaders::class, RecordRequestMetrics::class]);
        $middleware->api(append: [SetLocale::class, SecurityHeaders::class, RecordRequestMetrics::class]);
        $middleware->throttleApi();
        $middleware->alias(['approved' => EnsureUserIsApproved::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errors also go to the monitoring dashboard; the usual log entry is kept.
        $exceptions->report(function (Throwable $exception): void {
            app(MonitoringRecorder::class)->exception($exception);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
