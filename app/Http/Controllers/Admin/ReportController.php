<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Models\ReportSetting;
use App\Services\ReportStatisticsService;
use Illuminate\View\View;

/**
 * Charts of the submitted reports per chamber and regional court (routes guarded by can:access-admin).
 */
class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportStatisticsService $reports): View
    {
        return view('admin.reports', $this->data($request, $reports));
    }

    /**
     * Printable report laid out for "Save as PDF", as set in the report settings.
     */
    public function print(ReportFilterRequest $request, ReportStatisticsService $reports): View
    {
        return view('admin.reports-print', $this->data($request, $reports));
    }

    /**
     * @return array{report: array<string, mixed>, year: ?int, settings: ReportSetting}
     */
    private function data(ReportFilterRequest $request, ReportStatisticsService $reports): array
    {
        $year = $request->year();

        return [
            'report' => $reports->report($year),
            'year' => $year,
            'settings' => ReportSetting::current(),
        ];
    }
}
