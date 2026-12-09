<?php

namespace Tests\Feature;

use App\Models\OrganizationUnit;
use App\Models\Report;
use App\Models\ReportOutcome;
use App\Models\ReportSetting;
use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use App\Services\ReportExtractor;
use App\Services\ReportStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : Extraction des signalements à la soumission, page Statistiques, version imprimable et réglages du Paramétrage.
 *
 * @author Hamza SRAIDI
 */
class ReportStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = ['المآل المقترح تخصيصه للشكاية', 'الجهاز المعني بها', 'موضوع الشكاية', 'تاريخ التوصل بها', 'مراجع الشكاية'];

    public function test_only_admins_can_open_the_report_statistics(): void
    {
        $this->get('/admin/reports')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/reports')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/reports')->assertOk()->assertSee('Statistiques des signalements');
    }

    public function test_filled_rows_below_the_header_become_typed_reports(): void
    {
        $reports = app(ReportExtractor::class)->extract([
            ['Liste 2025', null, null, null, null],
            self::HEADER,
            ['حفظ الشكاية', 'جماعة', 'موضوع', '03/01/2025', 'ش/2025/0001'],
            [null, null, null, null, null],
            [' حفظ  الشكاية ', 'جماعة', 'موضوع', '45657', null],
            ['', 'جماعة', 'موضوع', 'bientôt', null],
        ]);

        $this->assertCount(3, $reports);
        $this->assertSame([3, 5, 6], array_column($reports, 'row_number'));
        $this->assertSame(['حفظ الشكاية', 'حفظ الشكاية', null], array_column($reports, 'outcome'));
        $this->assertSame(['2025-01-03', '2024-12-31', null], array_column($reports, 'received_on'));
        $this->assertSame('ش/2025/0001', $reports[0]['reference']);
        $this->assertSame('موضوع', $reports[0]['values']['موضوع الشكاية']);
    }

    public function test_without_known_headers_the_first_filled_row_is_the_header(): void
    {
        $reports = app(ReportExtractor::class)->extract([[null], ['Objet', null], ['a', '01/01/2025'], ['b', null]]);

        $this->assertCount(2, $reports);
        $this->assertNull($reports[0]['outcome']);
        $this->assertSame(['Objet' => 'a', 'B' => '01/01/2025'], $reports[0]['values']);
    }

    public function test_submitting_stores_the_reports_and_their_outcomes_once(): void
    {
        $sheet = Spreadsheet::factory()->create(['cells' => [self::HEADER, ['حفظ الشكاية', 'a', 'b', null, null], ['حفظ الشكاية', 'c', 'd', null, null]]]);

        $this->actingAs($sheet->user)->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")->assertCreated();
        $this->actingAs($sheet->user)->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")->assertCreated();

        $this->assertSame(1, ReportOutcome::query()->count());
        $this->assertSame(4, Report::query()->count());
        $this->assertSame(2, Report::query()->current()->count());
        $this->assertSame(2, $sheet->user->reports()->whereIn('spreadsheet_submission_id', [$sheet->latestSubmission()->value('id')])->count());

        // Supprimer le tableau supprime ses soumissions et leurs signalements.
        $sheet->delete();
        $this->assertSame(0, Report::query()->count());
    }

    public function test_the_command_extracts_reports_of_existing_submissions(): void
    {
        SpreadsheetSubmission::factory()->create(['cells' => [self::HEADER, ['تعميق البحث', 'x', 'y', null, null]]]);

        $this->artisan('app:extract-reports')->expectsOutputToContain('1 reports extracted from 1 submissions')->assertSuccessful();
        $this->artisan('app:extract-reports')->assertSuccessful();

        $this->assertSame(1, Report::query()->count());
        $this->assertSame('تعميق البحث', Report::query()->sole()->outcome->label);
    }

    public function test_report_groups_current_reports_per_unit_outcome_and_year(): void
    {
        $chamber = OrganizationUnit::factory()->chamber()->create();
        $court = OrganizationUnit::factory()->create();
        $this->submit($chamber, 2025, [self::HEADER, ['حفظ الشكاية', 'x', 'y', null, null], ['تعميق البحث', 'x', 'y', null, null]]);
        $sheet = $this->submit($court, 2025, [self::HEADER, ['حفظ الشكاية', 'x', 'y', null, null]]);
        // Une soumission plus récente du même tableau remplace l'ancienne.
        $this->storeSubmission($sheet, $court, [self::HEADER, ['حفظ الشكاية', 'x', 'y', null, null], ['حفظ الشكاية', 'x', 'y', null, null], [null, 'x', 'y', null, null]]);
        $this->submit($court, 2024, [self::HEADER, ['تعميق البحث', 'x', 'y', null, null]]);
        // Les brouillons ne comptent jamais.
        Spreadsheet::factory()->create(['year' => 2025, 'cells' => [self::HEADER, ['حفظ الشكاية', 'x', 'y', null, null]]]);

        $report = app(ReportStatisticsService::class)->report();
        $courts = $report['groups']['regional_court'];

        $this->assertSame(6, $report['total']);
        $this->assertSame([2025, 2024], $report['years']);
        $this->assertSame(2, $report['groups']['chamber']['total']);
        $this->assertSame(4, $courts['total']);
        $this->assertSame(['حفظ الشكاية' => 2, 'تعميق البحث' => 1, 'Non renseigné' => 1], $courts['outcomes']);

        $courtsIn2025 = app(ReportStatisticsService::class)->report(2025)['groups']['regional_court'];
        $this->assertSame(3, $courtsIn2025['total']);
        $this->assertEquals(['حفظ الشكاية' => 2, 'Non renseigné' => 1], $courtsIn2025['units']->firstWhere('unit.id', $court->id)['outcomes']);
    }

    public function test_page_shows_units_and_outcomes(): void
    {
        $chamber = OrganizationUnit::factory()->chamber()->create(['name_fr' => 'Chambre 3']);
        $this->submit($chamber, 2025, [self::HEADER, ['حفظ الشكاية', 'x', 'y', null, null]]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/reports?year=2025')
            ->assertOk()
            ->assertSee('Chambre 3')
            ->assertSee('حفظ الشكاية')
            ->assertSee('data-chart="grouped" data-type="totals"', false)
            ->assertSee('Exporter en PDF')
            ->assertSeeText('Période : Année 2025');
    }

    public function test_print_view_follows_the_year_and_the_settings(): void
    {
        $chamber = OrganizationUnit::factory()->chamber()->create(['name_fr' => 'Chambre 3']);
        $this->submit($chamber, 2025, [self::HEADER, ['حفظ الشكاية', 'x', 'y', null, null]]);
        ReportSetting::factory()->create([
            'title' => 'Rapport annuel',
            'sections' => [...ReportSetting::defaults()['sections'], 'outcomes-regional_court' => false],
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/reports')
            ->assertSee(route('admin.reports.print', ['autoprint' => 1]));

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/reports/print?year=2025')
            ->assertOk()
            ->assertSee('Rapport annuel')
            ->assertSeeText('Période : Année 2025')
            ->assertSee('Chambre 3')
            ->assertSee('id="outcomes-chamber"', false)
            ->assertDontSee('id="outcomes-regional_court"', false);

        $this->actingAs(User::factory()->create())->get('/admin/reports/print')->assertForbidden();
    }

    public function test_page_applies_the_report_settings(): void
    {
        ReportSetting::factory()->create([
            'palette' => 'pastel',
            'title' => 'Bilan annuel des signalements',
            'sections' => [...ReportSetting::defaults()['sections'], 'kpis' => false],
            'chart_types' => [...ReportSetting::defaults()['chart_types'], 'share-chamber' => 'donut'],
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Bilan annuel des signalements')
            ->assertSee('data-chart="share" data-type="donut"', false)
            ->assertSee(e(json_encode(ReportSetting::PALETTES['pastel'])), false)
            ->assertSee('gap-4 print:hidden', false);
    }

    public function test_admin_saves_the_report_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Paramétrage');

        $this->actingAs($admin)->put('/admin/settings', [
            'palette' => 'earth',
            'outcome_color' => '#1D4ED8',
            'chart_titles' => ['share-chamber' => ['fr' => 'Signalements par chambre', 'ar' => 'الشكايات حسب الغرف']],
            'title' => 'Titre du PDF',
            'description' => 'Texte imprimé',
            'sections' => ['share-chamber', 'outcomes-chamber'],
            'chart_types' => ['share-chamber' => 'hbar', 'share-regional_court' => 'pie', 'outcomes-chamber' => 'line', 'outcomes-regional_court' => 'stacked'],
        ])->assertRedirect('/admin/settings');

        $settings = ReportSetting::query()->sole();
        $this->assertSame('earth', $settings->palette);
        $this->assertSame('#1d4ed8', $settings->outcome_color);
        $this->assertSame('Signalements par chambre', $settings->chartTitle('share-chamber', 'fr'));
        $this->assertSame('الشكايات حسب الغرف', $settings->chartTitle('share-chamber', 'ar'));
        $this->assertSame('Répartition des signalements reçus par les cours régionales des comptes', $settings->chartTitle('share-regional_court', 'fr'));
        $this->assertSame('Titre du PDF', $settings->title);
        $this->assertTrue($settings->exports('share-chamber'));
        $this->assertFalse($settings->exports('kpis'));
        $this->assertSame('line', $settings->chartType('outcomes-chamber'));
        $this->assertSame($admin->id, $settings->updated_by);

        $this->actingAs($admin)->put('/admin/settings', [
            'palette' => 'rainbow',
            'chart_types' => ['share-chamber' => 'radar'],
        ])->assertSessionHasErrors(['palette', 'outcome_color', 'chart_types.share-chamber', 'chart_types.outcomes-chamber']);

        $this->actingAs(User::factory()->create())->get('/admin/settings')->assertForbidden();
    }

    /**
     * @param  array<int, array<int, mixed>>  $cells
     */
    private function submit(OrganizationUnit $unit, int $year, array $cells): Spreadsheet
    {
        $user = User::factory()->create(['organization_unit_id' => $unit->id]);
        $sheet = Spreadsheet::factory()->for($user)->create(['year' => $year, 'cells' => $cells]);
        $this->storeSubmission($sheet, $unit, $cells);

        return $sheet;
    }

    /**
     * @param  array<int, array<int, mixed>>  $cells
     */
    private function storeSubmission(Spreadsheet $sheet, OrganizationUnit $unit, array $cells): void
    {
        $submission = SpreadsheetSubmission::factory()->for($sheet)->create(['organization_unit_id' => $unit->id, 'cells' => $cells]);
        app(ReportExtractor::class)->store($submission);
    }
}
