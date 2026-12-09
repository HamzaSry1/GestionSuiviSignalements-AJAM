<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMonitoringSettingRequest;
use App\Models\MonitoringEntry;
use App\Models\MonitoringSetting;
use App\Services\MonitoringDashboard;
use App\Services\MonitoringRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page « Monitoring » des administrateurs : activité, performances, erreurs, sécurité et état du serveur,
 * avec le panneau « Contrôle » qui règle le module. Routes réservées aux administrateurs.
 *
 * Les chiffres sont calculés par MonitoringDashboard à partir du journal monitoring_entries,
 * alimenté par MonitoringRecorder.
 *
 * @author Hamza SRAIDI
 */
class MonitoringController extends Controller
{
    /**
     * La page complète, ou seulement ses panneaux quand la page se rafraîchit toute seule
     * (requête JavaScript portant l'en-tête X-Monitoring-Refresh). Le paramètre « period »
     * choisit la période affichée : 1h, 24h, 7d ou 30d.
     */
    public function index(Request $request, MonitoringRecorder $recorder): View
    {
        $settings = $recorder->settings();
        $dashboard = new MonitoringDashboard((string) $request->query('period', '24h'));

        $data = [
            'settings' => $settings,
            'period' => $dashboard->period(),
            'sections' => $dashboard->sections($settings),
        ];

        return $request->hasHeader('X-Monitoring-Refresh')
            ? view('admin.monitoring.panels', $data)
            : view('admin.monitoring.index', $data);
    }

    /**
     * Enregistre les réglages du panneau « Contrôle » (une seule ligne en base, créée au premier
     * enregistrement) et note l'administrateur qui les a modifiés.
     */
    public function update(UpdateMonitoringSettingRequest $request): RedirectResponse
    {
        $settings = MonitoringSetting::query()->first() ?? new MonitoringSetting;
        $settings->fill([...$request->settings(), 'updated_by' => $request->user()->id])->save();

        return to_route('admin.monitoring', $request->only('period'))->with('status', 'monitoring-settings-saved');
    }

    /**
     * Vide tout le journal de monitoring (« Vider l'historique »). Les données de l'application
     * (tableaux, soumissions, comptes) ne sont pas touchées.
     */
    public function destroy(Request $request): RedirectResponse
    {
        MonitoringEntry::query()->delete();

        return to_route('admin.monitoring', $request->only('period'))->with('status', 'monitoring-cleared');
    }
}
