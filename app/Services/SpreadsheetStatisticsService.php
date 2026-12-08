<?php

namespace App\Services;

use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only metrics over every user's spreadsheets, for the admin dashboard.
 */
class SpreadsheetStatisticsService
{
    /** Users who edited a sheet within this many days count as active. */
    public const ACTIVE_DAYS = 30;

    /**
     * @return array{
     *     users: int,
     *     spreadsheets: int,
     *     active_users: int,
     *     avg_per_user: float,
     *     filled_cells: int,
     *     used_rows: int,
     *     per_year: Collection<int, object{year:int, total:int}>,
     *     top_users: Collection<int, User>,
     *     recent: Collection<int, Spreadsheet>
     * }
     */
    public function overview(): array
    {
        $users = User::query()->count();
        $spreadsheets = Spreadsheet::query()->count();
        [$filledCells, $usedRows] = $this->countContent();

        return [
            'users' => $users,
            'spreadsheets' => $spreadsheets,
            'active_users' => Spreadsheet::query()
                ->where('updated_at', '>=', now()->subDays(self::ACTIVE_DAYS))
                ->distinct()
                ->count('user_id'),
            'avg_per_user' => $users > 0 ? round($spreadsheets / $users, 1) : 0.0,
            'filled_cells' => $filledCells,
            'used_rows' => $usedRows,
            'per_year' => Spreadsheet::query()
                ->select('year', DB::raw('count(*) as total'))
                ->groupBy('year')
                ->orderByDesc('year')
                ->get(),
            'top_users' => User::query()
                ->withCount('spreadsheets')
                ->withMax('spreadsheets', 'updated_at')
                ->orderByDesc('spreadsheets_count')
                ->limit(10)
                ->get(),
            'recent' => Spreadsheet::query()
                ->with('user:id,name')
                ->select(['id', 'user_id', 'year', 'title', 'updated_at'])
                ->latest('updated_at')
                ->limit(10)
                ->get(),
        ];
    }

    /**
     * Count non-empty cells and rows holding at least one value, streaming the
     * grids in chunks so memory stays flat as the number of sheets grows.
     *
     * @return array{0:int, 1:int}
     */
    private function countContent(): array
    {
        $cells = 0;
        $rows = 0;

        Spreadsheet::query()->select(['id', 'cells'])->lazyById(100)->each(function (Spreadsheet $sheet) use (&$cells, &$rows): void {
            foreach ($sheet->cells ?? [] as $row) {
                $filled = count(array_filter($row, fn ($cell) => $cell !== null && $cell !== ''));
                $cells += $filled;
                $rows += $filled > 0 ? 1 : 0;
            }
        });

        return [$cells, $rows];
    }
}
