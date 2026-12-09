<?php

namespace App\Http\Middleware;

use App\Services\MonitoringRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Measures each page and API call for the monitoring module, after the response has been sent.
 *
 * @author Hamza SRAIDI
 */
class RecordRequestMetrics
{
    public function __construct(private MonitoringRecorder $recorder) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Records the request once the response is on its way; the automatic refresh of the monitoring page is not counted.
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
