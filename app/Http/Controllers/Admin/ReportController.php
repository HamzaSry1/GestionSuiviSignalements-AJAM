<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Services\ReportStatisticsService;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Charts of the submitted reports per chamber and regional court (route guarded by can:access-admin).
     * The page prints to PDF with the application's letterhead.
     */
    public function __invoke(ReportFilterRequest $request, ReportStatisticsService $reports): View
    {
        $filters = $request->filters();

        return view('admin.reports', [
            'report' => $reports->report($filters['year'], $filters['from'], $filters['to']),
            'filters' => $filters,
        ]);
    }
}
