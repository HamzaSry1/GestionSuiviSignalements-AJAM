<?php

namespace App\Services;

use App\Enums\OrganizationUnitType;
use App\Models\OrganizationUnit;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Figures on the reports (signalements) users submitted, computed in SQL on the
 * reports table. Only the reports of the latest submission of each spreadsheet
 * count, for the unit the spreadsheet was submitted from.
 */
class ReportStatisticsService
{
    /** Header of the column holding the outcome proposed for each report. */
    public const OUTCOME_HEADER = 'المآل المقترح تخصيصه للشكاية';

    public function __construct(private SpreadsheetStatisticsService $statistics) {}

    /**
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
    public function report(?int $year = null, ?string $from = null, ?string $to = null): array
    {
        // SELECT s.organization_unit_id, COUNT(*) FROM reports ... GROUP BY s.organization_unit_id
        $reportsPerUnit = $this->currentReports($year, $from, $to)
            ->selectRaw('spreadsheet_submissions.organization_unit_id as unit_id, count(*) as total')
            ->groupBy('spreadsheet_submissions.organization_unit_id')
            ->toBase()
            ->get();

        // SELECT s.organization_unit_id, o.label, COUNT(*) FROM reports ... GROUP BY s.organization_unit_id, o.label
        $outcomesPerUnit = $this->currentReports($year, $from, $to)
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
            // Most frequent first; ties by label, with "not specified" last.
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
     * Reports of the latest submission of each spreadsheet, joined to their submission,
     * limited to a spreadsheet year and a range of reception dates (Y-m-d) when given.
     *
     * @return Builder<Report>
     */
    private function currentReports(?int $year, ?string $from, ?string $to): Builder
    {
        return Report::query()
            ->current()
            ->join('spreadsheet_submissions', 'spreadsheet_submissions.id', '=', 'reports.spreadsheet_submission_id')
            ->when($year, fn (Builder $query) => $query->where('spreadsheet_submissions.year', $year))
            ->when($from, fn (Builder $query) => $query->whereDate('reports.received_on', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('reports.received_on', '<=', $to));
    }
}
