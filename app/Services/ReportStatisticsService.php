<?php

namespace App\Services;

use App\Enums\OrganizationUnitType;
use App\Models\OrganizationUnit;
use App\Models\SpreadsheetSubmission;
use Illuminate\Support\Collection;

/**
 * Figures on the reports (signalements) users submitted: one report is one
 * filled row below the header row of the latest submission of each spreadsheet.
 * Reports count for the unit the spreadsheet was submitted from.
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
     *     without_outcome_column: int,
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
        $perUnit = [];
        $unassigned = 0;
        $withoutOutcomeColumn = 0;

        $this->statistics->latestSubmissions()
            ->when($year, fn ($query) => $query->where('year', $year))
            ->select(['id', 'organization_unit_id', 'cells'])
            ->lazyById(100)
            ->each(function (SpreadsheetSubmission $submission) use (&$perUnit, &$unassigned, &$withoutOutcomeColumn): void {
                $analysis = $this->analyse($submission->cells ?? []);

                if ($submission->organization_unit_id === null) {
                    $unassigned += $analysis['reports'];

                    return;
                }
                if ($analysis['outcomes'] === null && $analysis['reports'] > 0) {
                    $withoutOutcomeColumn++;
                }

                $unit = &$perUnit[$submission->organization_unit_id];
                $unit['reports'] = ($unit['reports'] ?? 0) + $analysis['reports'];
                foreach ($analysis['outcomes'] ?? [] as $outcome => $count) {
                    $unit['outcomes'][$outcome] = ($unit['outcomes'][$outcome] ?? 0) + $count;
                }
                unset($unit);
            });

        $units = OrganizationUnit::query()->ordered()->get();
        $groups = [];
        foreach ([OrganizationUnitType::Chamber, OrganizationUnitType::RegionalCourt] as $type) {
            $rows = $units->where('type', $type)->values()->map(fn (OrganizationUnit $unit): array => [
                'unit' => $unit,
                'reports' => $perUnit[$unit->id]['reports'] ?? 0,
                'outcomes' => $perUnit[$unit->id]['outcomes'] ?? [],
            ]);

            $outcomes = [];
            foreach ($rows as $row) {
                foreach ($row['outcomes'] as $outcome => $count) {
                    $outcomes[$outcome] = ($outcomes[$outcome] ?? 0) + $count;
                }
            }
            arsort($outcomes);

            $groups[$type->value] = [
                'type' => $type,
                'total' => $rows->sum('reports'),
                'units' => $rows,
                'outcomes' => $outcomes,
            ];
        }

        return [
            'years' => $this->statistics->latestSubmissions()->distinct()->orderByDesc('year')->pluck('year')->all(),
            'total' => array_sum(array_column($groups, 'total')) + $unassigned,
            'unassigned' => $unassigned,
            'without_outcome_column' => $withoutOutcomeColumn,
            'groups' => $groups,
        ];
    }

    /**
     * Count the reports of one sheet and the outcomes they were given. The header
     * row is the one holding the outcome column, or else the first filled row.
     * Outcomes are null when the sheet has no outcome column.
     *
     * @param  array<int, array<int, mixed>>  $cells
     * @return array{reports: int, outcomes: array<string, int>|null}
     */
    public function analyse(array $cells): array
    {
        $headerRow = null;
        $outcomeColumn = null;
        foreach ($cells as $index => $row) {
            foreach ($row as $column => $value) {
                if ($this->normalize($value) === self::OUTCOME_HEADER) {
                    $headerRow = $index;
                    $outcomeColumn = $column;
                    break 2;
                }
            }
        }
        $headerRow ??= collect($cells)->search(fn (array $row): bool => $this->isFilled($row));
        if ($headerRow === false || $headerRow === null) {
            return ['reports' => 0, 'outcomes' => $outcomeColumn === null ? null : []];
        }

        $reports = 0;
        $outcomes = [];
        foreach (array_slice($cells, $headerRow + 1) as $row) {
            if (! $this->isFilled($row)) {
                continue;
            }
            $reports++;
            if ($outcomeColumn !== null) {
                $outcome = $this->normalize($row[$outcomeColumn] ?? null);
                $outcome = $outcome === '' ? __('Not specified') : $outcome;
                $outcomes[$outcome] = ($outcomes[$outcome] ?? 0) + 1;
            }
        }

        return ['reports' => $reports, 'outcomes' => $outcomeColumn === null ? null : $outcomes];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isFilled(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->normalize($value) !== '') {
                return true;
            }
        }

        return false;
    }

    private function normalize(mixed $value): string
    {
        if ($value === null || is_array($value)) {
            return '';
        }

        return trim(preg_replace('/\s+/u', ' ', (string) $value));
    }
}
