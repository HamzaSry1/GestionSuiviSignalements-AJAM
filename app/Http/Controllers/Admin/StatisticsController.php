<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SpreadsheetStatisticsService;
use Illuminate\View\View;

/**
 * Page « Vue d'ensemble » de l'administration : l'état des tableaux de chaque chambre et cour.
 *
 * Le contrôleur ne calcule rien lui-même : il demande les chiffres à SpreadsheetStatisticsService
 * et les transmet à la vue. La route est protégée par can:access-admin (administrateurs seulement).
 *
 * @author Hamza SRAIDI
 */
class StatisticsController extends Controller
{
    /**
     * Affiche la vue d'ensemble (contrôleur à action unique, d'où __invoke).
     */
    public function __invoke(SpreadsheetStatisticsService $statistics): View
    {
        return view('admin.dashboard', [
            'stats' => $statistics->overview(),
            'activeDays' => SpreadsheetStatisticsService::ACTIVE_DAYS,
        ]);
    }
}
