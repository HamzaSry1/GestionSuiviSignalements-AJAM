<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportStatisticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Charts of the submitted reports per chamber and regional court (route guarded by can:access-admin).
     */
    public function __invoke(Request $request, ReportStatisticsService $reports): View
    {
        $year = $request->integer('year') ?: null;

        return view('admin.reports', [
            'report' => $reports->report($year),
            'year' => $year,
        ]);
    }
}
