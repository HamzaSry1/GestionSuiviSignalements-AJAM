<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SpreadsheetStatisticsService;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    /**
     * Admin-only overview of every user's spreadsheets (route guarded by can:access-admin).
     */
    public function __invoke(SpreadsheetStatisticsService $statistics): View
    {
        return view('admin.dashboard', [
            'stats' => $statistics->overview(),
            'activeDays' => SpreadsheetStatisticsService::ACTIVE_DAYS,
        ]);
    }
}
