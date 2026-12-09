<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateReportSettingRequest;
use App\Models\ReportSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Settings of the statistics display and of its PDF export (routes guarded by can:access-admin).
 */
class ReportSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.report-settings', ['settings' => ReportSetting::current()]);
    }

    public function update(UpdateReportSettingRequest $request): RedirectResponse
    {
        $settings = ReportSetting::query()->first() ?? new ReportSetting;
        $settings->fill([...$request->settings(), 'updated_by' => $request->user()->id])->save();

        return to_route('admin.settings.edit')->with('status', 'report-settings-saved');
    }
}
