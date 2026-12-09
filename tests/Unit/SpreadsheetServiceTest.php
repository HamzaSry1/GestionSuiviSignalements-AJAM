<?php

namespace Tests\Unit;

use App\Contracts\SpreadsheetRepositoryInterface;
use App\Models\Spreadsheet;
use App\Models\User;
use App\Services\SpreadsheetFormatting;
use App\Services\SpreadsheetService;
use Mockery;
use Tests\TestCase;

/**
 * Tests : Règles métier des tableaux : titre et grille par défaut, normalisation de la grille.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->addToAssertionCount(Mockery::getContainer()->mockery_getExpectationCount());
        Mockery::close();
        parent::tearDown();
    }

    public function test_create_uses_default_title_and_empty_grid(): void
    {
        $user = new User;
        $repo = Mockery::mock(SpreadsheetRepositoryInterface::class);
        $repo->shouldReceive('createForUser')->once()->with($user, Mockery::on(function (array $attrs) {
            return $attrs['year'] === 2026
                && $attrs['title'] === 'Tableau 2026'
                && count($attrs['cells']) === Spreadsheet::DEFAULT_ROWS
                && count($attrs['cells'][0]) === Spreadsheet::DEFAULT_COLS;
        }))->andReturn(new Spreadsheet);

        (new SpreadsheetService($repo, new SpreadsheetFormatting))->createForYear($user, 2026);
    }

    public function test_update_normalizes_the_grid(): void
    {
        $sheet = new Spreadsheet;
        $repo = Mockery::mock(SpreadsheetRepositoryInterface::class);
        $repo->shouldReceive('update')->once()->with($sheet, Mockery::on(
            fn (array $attrs) => $attrs['cells'] === [['a', null], [null, 3]] && isset($attrs['edited_at'])
        ))->andReturn($sheet);

        (new SpreadsheetService($repo, new SpreadsheetFormatting))->update($sheet, [
            'cells' => [3 => ['a', ''], 7 => [5 => '', 9 => 3]],
        ]);
    }
}
