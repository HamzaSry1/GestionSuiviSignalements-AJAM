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

/*
|--------------------------------------------------------------------------
| Démarrage de l'application
|--------------------------------------------------------------------------
|
| Crée l'application Laravel et déclare : les fichiers de routes, les middlewares appliqués
| à chaque requête (langue, en-têtes de sécurité, mesures du monitoring) et la gestion des erreurs.
|
| @author Hamza SRAIDI
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Permet aux pages Blade d'appeler /api/* avec le cookie de session (authentification SPA de Sanctum).
        $middleware->statefulApi();

        // Sur toutes les pages et l'API : langue choisie, en-têtes de sécurité, mesure pour le monitoring.
        $middleware->web(append: [SetLocale::class, SecurityHeaders::class, RecordRequestMetrics::class]);
        $middleware->api(append: [SetLocale::class, SecurityHeaders::class, RecordRequestMetrics::class]);
        $middleware->throttleApi();
        // « approved » : le compte doit avoir été validé par un administrateur.
        $middleware->alias(['approved' => EnsureUserIsApproved::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Les erreurs sont aussi envoyées au tableau de bord du monitoring ; l'écriture habituelle dans le journal est gardée.
        $exceptions->report(function (Throwable $exception): void {
            app(MonitoringRecorder::class)->exception($exception);
        });

        // Pour l'API, les erreurs sont renvoyées en JSON plutôt qu'en page HTML.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
