<?php

namespace App\Services;

use App\Models\ReportSetting;
use Illuminate\Support\Collection;

/**
 * Turns the figures of ReportStatisticsService into what the statistics page and its PDF show:
 * formatted shares, ordered rows and the data of the charts drawn by resources/js/charts.js.
 *
 * @author Hamza SRAIDI
 */
class ReportChartPresenter
{
    /**
     * A share as a percentage with one decimal, with the decimal comma in French ("70,4 %").
     */
    public function percent(int $value, int $total): string
    {
        $separator = app()->getLocale() === 'fr' ? ',' : '.';

        return number_format($total > 0 ? $value / $total * 100 : 0, 1, $separator, ' ').' %';
    }

    /**
     * Units of a group, the one with the most outcomes first.
     *
     * @param  array{units: Collection<int, array{unit: mixed, reports: int, outcomes: array<string, int>}>}  $group
     * @return Collection<int, array{unit: mixed, reports: int, outcomes: array<string, int>}>
     */
    public function outcomeRows(array $group, bool $withoutEmpty = false): Collection
    {
        return $group['units']
            ->when($withoutEmpty, fn (Collection $units): Collection => $units->filter(fn (array $row): bool => $row['outcomes'] !== []))
            ->sortByDesc(fn (array $row): int => array_sum($row['outcomes']))
            ->values();
    }

    /**
     * Data of the chart of the number of reports per unit (pie, donut or bars).
     *
     * @param  array{units: Collection<int, array{unit: mixed, reports: int}>}  $group
     * @return array{title: string, items: list<array{label: string, value: int}>}
     */
    public function shareChart(array $group, ReportSetting $settings, string $section): array
    {
        return [
            'title' => $settings->chartTitle($section),
            'items' => $group['units']->map(fn (array $row): array => ['label' => $row['unit']->name, 'value' => $row['reports']])->values()->all(),
        ];
    }

    /**
     * Data of the chart of the outcomes proposed per unit.
     *
     * @param  array{outcomes: array<string, int>}  $group
     * @param  Collection<int, array{unit: mixed, outcomes: array<string, int>}>  $rows
     * @return array{title: string, color: string, series: list<array{key: string, label: string}>, groups: list<array{label: string, values: object}>}
     */
    public function outcomesChart(array $group, Collection $rows, ReportSetting $settings, string $section): array
    {
        return [
            'title' => $settings->chartTitle($section),
            'color' => $settings->outcome_color,
            'series' => array_map(fn (string $outcome): array => ['key' => $outcome, 'label' => $outcome], array_keys($group['outcomes'])),
            'groups' => $rows->map(fn (array $row): array => ['label' => $row['unit']->name, 'values' => (object) $row['outcomes']])->all(),
        ];
    }
}
