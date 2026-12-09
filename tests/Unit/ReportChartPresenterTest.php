<?php

namespace Tests\Unit;

use App\Services\ReportChartPresenter;
use Tests\TestCase;

/**
 * Tests : Mise en forme des chiffres et des données des graphiques de la page Statistiques.
 *
 * @author Hamza SRAIDI
 */
class ReportChartPresenterTest extends TestCase
{
    public function test_percent_uses_the_decimal_separator_of_the_locale(): void
    {
        $presenter = new ReportChartPresenter;

        app()->setLocale('fr');
        $this->assertSame('70,4 %', $presenter->percent(76, 108));
        $this->assertSame('0,0 %', $presenter->percent(0, 0));

        app()->setLocale('ar');
        $this->assertSame('70.4 %', $presenter->percent(76, 108));
    }

    public function test_outcome_rows_put_the_busiest_unit_first(): void
    {
        $group = ['units' => collect([
            ['unit' => 'A', 'reports' => 0, 'outcomes' => []],
            ['unit' => 'B', 'reports' => 3, 'outcomes' => ['x' => 1, 'y' => 2]],
            ['unit' => 'C', 'reports' => 5, 'outcomes' => ['x' => 5]],
        ])];

        $presenter = new ReportChartPresenter;

        $this->assertSame(['C', 'B', 'A'], $presenter->outcomeRows($group)->pluck('unit')->all());
        $this->assertSame(['C', 'B'], $presenter->outcomeRows($group, withoutEmpty: true)->pluck('unit')->all());
    }
}
