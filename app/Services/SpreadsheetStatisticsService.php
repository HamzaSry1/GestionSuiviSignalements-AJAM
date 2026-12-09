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
 * Indicateurs de la page « Vue d'ensemble » de l'administration (lecture seule).
 *
 * Les indicateurs de contenu ne regardent que ce que les utilisateurs ont soumis (la dernière
 * soumission de chaque tableau), jamais les brouillons en cours d'édition.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetStatisticsService
{
    /** Un utilisateur qui a soumis un tableau dans ce nombre de jours compte comme actif. */
    public const ACTIVE_DAYS = 30;

    /**
     * Tous les indicateurs de la vue d'ensemble : comptes, tableaux créés et soumis, tableaux en attente
     * de soumission, utilisateurs actifs, cellules et lignes remplies, répartition par année et par unité,
     * utilisateurs les plus actifs et dernières soumissions.
     *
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
     * Chaque unité avec son nombre d'utilisateurs, de tableaux créés, de tableaux soumis (dernière version
     * de chacun, comptée pour l'unité depuis laquelle il a été envoyé) et la date de sa dernière soumission.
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
                    SpreadsheetSubmission::latestIds(),
                ),
            ])
            ->withMax('submissions', 'submitted_at')
            ->get();
    }

    /**
     * La soumission la plus récente de chaque tableau (requête réutilisée par d'autres services).
     *
     * @return Builder<SpreadsheetSubmission>
     */
    public function latestSubmissions(): Builder
    {
        return SpreadsheetSubmission::query()->whereIn(
            'id',
            SpreadsheetSubmission::latestIds(),
        );
    }

    /**
     * Compte les cellules remplies et les lignes contenant au moins une valeur dans les dernières
     * soumissions. Les soumissions sont lues par paquets de 100, pour que la mémoire reste stable.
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
