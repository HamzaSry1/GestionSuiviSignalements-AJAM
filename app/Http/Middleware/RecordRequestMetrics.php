<?php

namespace App\Http\Middleware;

use App\Services\MonitoringRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mesure chaque page et chaque appel API pour le module de monitoring.
 *
 * La mesure est faite dans terminate(), c'est-à-dire après l'envoi de la réponse : l'utilisateur
 * n'attend jamais l'enregistrement. Ajouté aux groupes « web » et « api » dans bootstrap/app.php.
 *
 * @author Hamza SRAIDI
 */
class RecordRequestMetrics
{
    public function __construct(private MonitoringRecorder $recorder) {}

    /**
     * Ne fait rien à l'aller : la requête continue normalement.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Enregistre la requête une fois la réponse partie, avec sa durée depuis le début du traitement.
     * Le rafraîchissement automatique de la page Monitoring n'est pas compté, pour ne pas fausser les chiffres.
     */
    public function terminate(Request $request, Response $response): void
    {
        if ($request->hasHeader('X-Monitoring-Refresh')) {
            return;
        }

        $startedAt = $request->server('REQUEST_TIME_FLOAT') ?: (defined('LARAVEL_START') ? LARAVEL_START : microtime(true));

        $this->recorder->request($request, $response, (int) round((microtime(true) - $startedAt) * 1000));
    }
}
