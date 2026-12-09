<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizationUnit;
use App\Models\SpreadsheetSubmission;
use App\Notifications\SpreadsheetSubmittedNotification;
use App\Services\SpreadsheetStatisticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pages « Soumissions » de l'administration : les tableaux envoyés par les chambres et les cours.
 * Routes réservées aux administrateurs.
 *
 * @author Hamza SRAIDI
 */
class SubmissionController extends Controller
{
    /**
     * Dernière version soumise de chaque tableau, la plus récente en premier, filtrable par unité.
     * Pour chaque ligne, on compte aussi le nombre de versions envoyées, et on repère celles qui
     * n'ont pas encore été ouvertes (notification non lue) pour les mettre en évidence.
     */
    public function index(Request $request, SpreadsheetStatisticsService $statistics): View
    {
        Gate::authorize('viewAny', SpreadsheetSubmission::class);

        $unitId = $request->integer('unit') ?: null;

        $submissions = $statistics->latestSubmissions()
            ->with(['user:id,name,email', 'organizationUnit'])
            ->when($unitId, fn ($query) => $query->where('organization_unit_id', $unitId))
            ->select(['id', 'spreadsheet_id', 'user_id', 'organization_unit_id', 'year', 'title', 'submitted_at'])
            ->addSelect(['versions_count' => SpreadsheetSubmission::query()
                ->from('spreadsheet_submissions', 'history')
                ->selectRaw('count(*)')
                ->whereColumn('history.spreadsheet_id', 'spreadsheet_submissions.spreadsheet_id'),
            ])
            ->latest('submitted_at')
            ->paginate(25)
            ->withQueryString();

        $unreadSubmissionIds = $request->user()->unreadNotifications()
            ->where('type', SpreadsheetSubmittedNotification::class)
            ->get()
            ->pluck('data.submission_id')
            ->all();

        return view('admin.submissions.index', [
            'submissions' => $submissions,
            'unreadSubmissionIds' => $unreadSubmissionIds,
            'units' => OrganizationUnit::query()->ordered()->get(),
            'unitId' => $unitId,
        ]);
    }

    /**
     * Grille en lecture seule d'une soumission ; l'ouvrir marque sa notification comme lue
     * (la pastille rouge de l'en-tête diminue d'autant).
     */
    public function show(Request $request, SpreadsheetSubmission $submission): View
    {
        Gate::authorize('view', $submission);

        $request->user()->unreadNotifications()
            ->where('type', SpreadsheetSubmittedNotification::class)
            ->get()
            ->filter(fn ($notification): bool => $notification->data['submission_id'] === $submission->id)
            ->each->markAsRead();

        return view('admin.submissions.show', ['submission' => $submission->load(['user:id,name,email', 'organizationUnit'])]);
    }
}
