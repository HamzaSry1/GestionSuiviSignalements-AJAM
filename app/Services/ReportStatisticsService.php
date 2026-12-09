<?php

namespace App\Services;

use App\Enums\OrganizationUnitType;
use App\Models\OrganizationUnit;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Chiffres de la page Statistiques sur les signalements soumis, calculés en SQL sur la table reports.
 *
 * Seuls comptent les signalements de la dernière soumission de chaque tableau, rattachés à l'unité
 * depuis laquelle le tableau a été soumis. Les résultats sont groupés par type d'unité (chambres,
 * cours régionales) puis par unité, avec la répartition des aboutissements proposés.
 *
 * @author Hamza SRAIDI
 */
class ReportStatisticsService
{
    /** Titre (en arabe) de la colonne qui contient l'aboutissement proposé pour chaque signalement. */
    public const OUTCOME_HEADER = 'المآل المقترح تخصيصه للشكاية';

    public function __construct(private SpreadsheetStatisticsService $statistics) {}

    /**
     * Toutes les données de la page Statistiques pour une année (ou toutes les années si null) :
     * années disponibles, total, signalements sans unité, et pour chaque groupe ses unités et ses aboutissements.
     *
     * @return array{
     *     years: list<int>,
     *     total: int,
     *     unassigned: int,
     *     groups: array<string, array{
     *         type: OrganizationUnitType,
     *         total: int,
     *         units: Collection<int, array{unit: OrganizationUnit, reports: int, outcomes: array<string, int>}>,
     *         outcomes: array<string, int>
     *     }>
     * }
     */
    public function report(?int $year = null): array
    {
        // Nombre de signalements par unité : SELECT s.organization_unit_id, COUNT(*) ... GROUP BY s.organization_unit_id
        $reportsPerUnit = $this->currentReports($year)
            ->selectRaw('spreadsheet_submissions.organization_unit_id as unit_id, count(*) as total')
            ->groupBy('spreadsheet_submissions.organization_unit_id')
            ->toBase()
            ->get();

        // Nombre par unité et par aboutissement : ... GROUP BY s.organization_unit_id, o.label
        $outcomesPerUnit = $this->currentReports($year)
            ->leftJoin('report_outcomes', 'report_outcomes.id', '=', 'reports.report_outcome_id')
            ->selectRaw('spreadsheet_submissions.organization_unit_id as unit_id, report_outcomes.label as outcome, count(*) as total')
            ->groupBy('spreadsheet_submissions.organization_unit_id', 'report_outcomes.label')
            ->toBase()
            ->get();

        $outcomesByUnit = [];
        foreach ($outcomesPerUnit as $row) {
            $outcomesByUnit[$row->unit_id][$row->outcome ?? __('Not specified')] = (int) $row->total;
        }
        $totals = $reportsPerUnit->pluck('total', 'unit_id')->map(fn ($total): int => (int) $total);

        // Chaque unité apparaît, même sans signalement (avec 0), dans son groupe.
        $units = OrganizationUnit::query()->ordered()->get();
        $groups = [];
        foreach ([OrganizationUnitType::Chamber, OrganizationUnitType::RegionalCourt] as $type) {
            $rows = $units->where('type', $type)->values()->map(fn (OrganizationUnit $unit): array => [
                'unit' => $unit,
                'reports' => $totals[$unit->id] ?? 0,
                'outcomes' => $outcomesByUnit[$unit->id] ?? [],
            ]);

            $outcomes = [];
            foreach ($rows as $row) {
                foreach ($row['outcomes'] as $outcome => $count) {
                    $outcomes[$outcome] = ($outcomes[$outcome] ?? 0) + $count;
                }
            }
            // Le plus fréquent d'abord ; à égalité, par libellé, et « Non précisé » en dernier.
            $notSpecified = __('Not specified');
            uksort($outcomes, fn (string $a, string $b): int => [$outcomes[$b], $a === $notSpecified ? 1 : 0, $a] <=> [$outcomes[$a], $b === $notSpecified ? 1 : 0, $b]);

            $groups[$type->value] = [
                'type' => $type,
                'total' => $rows->sum('reports'),
                'units' => $rows,
                'outcomes' => $outcomes,
            ];
        }

        return [
            'years' => $this->statistics->latestSubmissions()->distinct()->orderByDesc('year')->pluck('year')->all(),
            'total' => $totals->sum(),
            'unassigned' => $totals[''] ?? 0,
            'groups' => $groups,
        ];
    }

    /**
     * Requête de base : les signalements de la dernière soumission de chaque tableau, joints à leur
     * soumission, filtrés par année si demandé.
     *
     * @return Builder<Report>
     */
    private function currentReports(?int $year): Builder
    {
        return Report::query()
            ->current()
            ->join('spreadsheet_submissions', 'spreadsheet_submissions.id', '=', 'reports.spreadsheet_submission_id')
            ->when($year, fn (Builder $query) => $query->where('spreadsheet_submissions.year', $year));
    }
}
