<?php

namespace Tests\Feature;

use App\Models\OrganizationUnit;
use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use App\Services\ReportStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = [ReportStatisticsService::OUTCOME_HEADER, 'الجهاز المعني بها', 'موضوع الشكاية'];

    public function test_only_admins_can_open_the_report_statistics(): void
    {
        $this->get('/admin/reports')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/reports')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/reports')->assertOk()->assertSee('Statistiques des signalements');
    }

    public function test_a_report_is_a_filled_row_below_the_header_and_outcomes_are_counted(): void
    {
        $analysis = app(ReportStatisticsService::class)->analyse([
            ['Liste 2025', null, null],
            self::HEADER,
            ['حفظ الشكاية', 'جماعة', 'موضوع'],
            [null, null, null],
            [' حفظ  الشكاية ', 'جماعة', 'موضوع'],
            ['', 'جماعة', 'موضوع'],
            ['تعميق البحث', null, null],
        ]);

        $this->assertSame(4, $analysis['reports']);
        $this->assertSame(['حفظ الشكاية' => 2, 'Non renseigné' => 1, 'تعميق البحث' => 1], $analysis['outcomes']);
    }

    public function test_without_the_outcome_column_the_first_filled_row_is_the_header(): void
    {
        $analysis = app(ReportStatisticsService::class)->analyse([[null], ['Objet', 'Date'], ['a', '01/01/2025'], ['b', null]]);

        $this->assertSame(2, $analysis['reports']);
        $this->assertNull($analysis['outcomes']);
    }

    public function test_report_counts_latest_submissions_per_unit_and_year(): void
    {
        $chamber = OrganizationUnit::factory()->chamber()->create();
        $court = OrganizationUnit::factory()->create();
        $this->submit($chamber, 2025, [self::HEADER, ['حفظ الشكاية', 'x', 'y'], ['تعميق البحث', 'x', 'y']]);
        $sheet = $this->submit($court, 2025, [self::HEADER, ['حفظ الشكاية', 'x', 'y']]);
        // A newer submission of the same sheet replaces the older one.
        SpreadsheetSubmission::factory()->for($sheet)->create([
            'organization_unit_id' => $court->id,
            'cells' => [self::HEADER, ['حفظ الشكاية', 'x', 'y'], ['حفظ الشكاية', 'x', 'y'], ['حفظ الشكاية', 'x', 'y']],
        ]);
        $this->submit($court, 2024, [self::HEADER, ['تعميق البحث', 'x', 'y']]);
        // Drafts never count.
        Spreadsheet::factory()->create(['year' => 2025, 'cells' => [self::HEADER, ['حفظ الشكاية', 'x', 'y']]]);

        $report = app(ReportStatisticsService::class)->report();
        $chambers = $report['groups']['chamber'];
        $courts = $report['groups']['regional_court'];

        $this->assertSame(6, $report['total']);
        $this->assertSame([2025, 2024], $report['years']);
        $this->assertSame(2, $chambers['total']);
        $this->assertSame(4, $courts['total']);
        $this->assertSame(['حفظ الشكاية' => 3, 'تعميق البحث' => 1], $courts['outcomes']);

        $courtsIn2025 = app(ReportStatisticsService::class)->report(2025)['groups']['regional_court'];
        $this->assertSame(3, $courtsIn2025['total']);
        $this->assertSame(['حفظ الشكاية' => 3], $courtsIn2025['units']->firstWhere('unit.id', $court->id)['outcomes']);
    }

    public function test_page_shows_units_and_outcomes(): void
    {
        $chamber = OrganizationUnit::factory()->chamber()->create(['name_fr' => 'Chambre 3']);
        $this->submit($chamber, 2025, [self::HEADER, ['حفظ الشكاية', 'x', 'y']]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/reports?year=2025')
            ->assertOk()
            ->assertSee('Chambre 3')
            ->assertSee('حفظ الشكاية')
            ->assertSee('<svg', false);
    }

    /**
     * @param  array<int, array<int, mixed>>  $cells
     */
    private function submit(OrganizationUnit $unit, int $year, array $cells): Spreadsheet
    {
        $user = User::factory()->create(['organization_unit_id' => $unit->id]);
        $sheet = Spreadsheet::factory()->for($user)->create(['year' => $year, 'cells' => $cells]);
        SpreadsheetSubmission::factory()->for($sheet)->create(['organization_unit_id' => $unit->id, 'cells' => $cells]);

        return $sheet;
    }
}
