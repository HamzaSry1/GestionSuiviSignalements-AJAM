<?php

namespace App\Services;

use App\Models\OrganizationUnit;
use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only metrics for the admin dashboard. Content metrics only look at what
 * users submitted (the latest submission of each sheet), never at drafts.
 */
class SpreadsheetStatisticsService
{
    /** Users who submitted a sheet within this many days count as active. */
    public const ACTIVE_DAYS = 30;

    /**
     * @return array{
     *     users: int,
     *     spreadsheets: int,
     *     submitted: int,
     *     awaiting: int,
     *     active_users: int,
     *     filled_cells: int,
     *     used_rows: int,
     *     per_year: Collection<int, object{year:int, total:int}>,
     *     per_unit: Collection<int, OrganizationUnit>,
     *     top_users: Collection<int, User>,
     *     recent: Collection<int, SpreadsheetSubmission>
     * }
     */
    public function overview(): array
    {
        [$filledCells, $usedRows] = $this->countSubmittedContent();

        return [
            'users' => User::query()->count(),
            'spreadsheets' => Spreadsheet::query()->count(),
            'submitted' => $this->latestSubmissions()->count(),
            'awaiting' => Spreadsheet::query()
                ->select(['id', 'edited_at'])
                ->with('latestSubmission:id,spreadsheet_id,submitted_at')
                ->get()
                ->filter(fn (Spreadsheet $sheet): bool => $sheet->hasUnsubmittedChanges())
                ->count(),
            'active_users' => SpreadsheetSubmission::query()
                ->where('submitted_at', '>=', now()->subDays(self::ACTIVE_DAYS))
                ->distinct()
                ->count('user_id'),
            'filled_cells' => $filledCells,
            'used_rows' => $usedRows,
            'per_year' => $this->latestSubmissions()
                ->select('year', DB::raw('count(*) as total'))
                ->groupBy('year')
                ->orderByDesc('year')
                ->get(),
            'per_unit' => $this->perUnit(),
            'top_users' => User::query()
                ->whereHas('submissions')
                ->withCount(['submissions as submitted_count' => fn (Builder $query) => $query->select(DB::raw('count(distinct spreadsheet_id)'))])
                ->withMax('submissions', 'submitted_at')
                ->orderByDesc('submitted_count')
                ->limit(10)
                ->get(),
            'recent' => SpreadsheetSubmission::query()
                ->with(['user:id,name', 'organizationUnit'])
                ->select(['id', 'spreadsheet_id', 'user_id', 'organization_unit_id', 'year', 'title', 'submitted_at'])
                ->latest('submitted_at')
                ->limit(10)
                ->get(),
        ];
    }

    /**
     * Every unit with its users, created spreadsheets, submitted spreadsheets
     * (latest version of each, counted for the unit it was sent from) and last submission.
     *
     * @return Collection<int, OrganizationUnit>
     */
    public function perUnit(): Collection
    {
        return OrganizationUnit::query()
            ->ordered()
            ->withCount([
                'users',
                'spreadsheets',
                'submissions as submitted_count' => fn (Builder $query) => $query->whereIn(
                    'spreadsheet_submissions.id',
                    SpreadsheetSubmission::query()->selectRaw('max(id)')->groupBy('spreadsheet_id'),
                ),
            ])
            ->withMax('submissions', 'submitted_at')
            ->get();
    }

    /**
     * The most recent submission of each spreadsheet.
     *
     * @return Builder<SpreadsheetSubmission>
     */
    public function latestSubmissions(): Builder
    {
        return SpreadsheetSubmission::query()->whereIn(
            'id',
            SpreadsheetSubmission::query()->selectRaw('max(id)')->groupBy('spreadsheet_id'),
        );
    }

    /**
     * Count non-empty cells and rows holding at least one value in the latest
     * submissions, streamed in chunks so memory stays flat.
     *
     * @return array{0:int, 1:int}
     */
    private function countSubmittedContent(): array
    {
        $cells = 0;
        $rows = 0;

        $this->latestSubmissions()->select(['id', 'cells'])->lazyById(100)->each(function (SpreadsheetSubmission $submission) use (&$cells, &$rows): void {
            foreach ($submission->cells as $row) {
                $filled = count(array_filter($row, fn ($cell): bool => $cell !== null && $cell !== ''));
                $cells += $filled;
                $rows += $filled > 0 ? 1 : 0;
            }
        });

        return [$cells, $rows];
    }
}
