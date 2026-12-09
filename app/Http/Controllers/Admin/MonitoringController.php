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
 * Monitoring page of the administrators: activity, performance, errors, security and server health,
 * and the controls of the module (routes guarded by can:access-admin).
 *
 * @author Hamza SRAIDI
 */
class MonitoringController extends Controller
{
    /**
     * The whole page, or only its panels when the page refreshes itself.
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

    public function update(UpdateMonitoringSettingRequest $request): RedirectResponse
    {
        $settings = MonitoringSetting::query()->first() ?? new MonitoringSetting;
        $settings->fill([...$request->settings(), 'updated_by' => $request->user()->id])->save();

        return to_route('admin.monitoring', $request->only('period'))->with('status', 'monitoring-settings-saved');
    }

    /**
     * Deletes the whole monitoring log (the application's own data is not touched).
     */
    public function destroy(Request $request): RedirectResponse
    {
        MonitoringEntry::query()->delete();

        return to_route('admin.monitoring', $request->only('period'))->with('status', 'monitoring-cleared');
    }
}
