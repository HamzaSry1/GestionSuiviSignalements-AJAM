<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpreadsheetSubmission;
use App\Notifications\SpreadsheetSubmittedNotification;
use App\Services\SpreadsheetStatisticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Admin pages for spreadsheets users have submitted (routes guarded by can:access-admin).
 */
class SubmissionController extends Controller
{
    /**
     * The latest submission of every spreadsheet, newest first.
     */
    public function index(Request $request, SpreadsheetStatisticsService $statistics): View
    {
        Gate::authorize('viewAny', SpreadsheetSubmission::class);

        $submissions = $statistics->latestSubmissions()
            ->with('user:id,name,email')
            ->select(['id', 'spreadsheet_id', 'user_id', 'year', 'title', 'submitted_at'])
            ->addSelect(['versions_count' => SpreadsheetSubmission::query()
                ->from('spreadsheet_submissions', 'history')
                ->selectRaw('count(*)')
                ->whereColumn('history.spreadsheet_id', 'spreadsheet_submissions.spreadsheet_id'),
            ])
            ->latest('submitted_at')
            ->paginate(25);

        $unreadSubmissionIds = $request->user()->unreadNotifications()
            ->where('type', SpreadsheetSubmittedNotification::class)
            ->get()
            ->pluck('data.submission_id')
            ->all();

        return view('admin.submissions.index', compact('submissions', 'unreadSubmissionIds'));
    }

    /**
     * Read-only grid of one submission; opening it marks its notification as read.
     */
    public function show(Request $request, SpreadsheetSubmission $submission): View
    {
        Gate::authorize('view', $submission);

        $request->user()->unreadNotifications()
            ->where('type', SpreadsheetSubmittedNotification::class)
            ->get()
            ->filter(fn ($notification): bool => $notification->data['submission_id'] === $submission->id)
            ->each->markAsRead();

        return view('admin.submissions.show', ['submission' => $submission->load('user:id,name,email')]);
    }
}
