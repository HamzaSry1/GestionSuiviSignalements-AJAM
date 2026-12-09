<?php

namespace App\Services;

use App\Models\ReportSetting;
use Illuminate\Support\Collection;

/**
 * Mise en forme des chiffres de ReportStatisticsService pour la page Statistiques et son PDF :
 * pourcentages formatés, lignes triées et données des graphiques dessinés par resources/js/charts.js.
 *
 * Séparer cette présentation du calcul (ReportStatisticsService) garde les vues simples et permet
 * de tester la mise en forme seule (tests/Unit/ReportChartPresenterTest.php).
 *
 * @author Hamza SRAIDI
 */
class ReportChartPresenter
{
    /**
     * Une part en pourcentage avec une décimale, avec la virgule décimale en français (« 70,4 % »).
     */
    public function percent(int $value, int $total): string
    {
        $separator = app()->getLocale() === 'fr' ? ',' : '.';

        return number_format($total > 0 ? $value / $total * 100 : 0, 1, $separator, ' ').' %';
    }

    /**
     * Les unités d'un groupe (chambres ou cours), celle qui a le plus d'aboutissements en premier.
     * Avec $withoutEmpty, les unités sans aucun aboutissement sont retirées.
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
     * Données du graphique « nombre de signalements par unité » (secteurs, anneau ou barres).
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
     * Données du graphique « aboutissements proposés par unité » : une série par aboutissement,
     * un groupe de valeurs par unité, et la couleur choisie dans le Paramétrage.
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
