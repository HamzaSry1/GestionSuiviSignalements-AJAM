<?php

namespace Tests\Feature;

use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use App\Services\SpreadsheetStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : Administration : accès réservé, page d'accueil des administrateurs, vue d'ensemble et exactitude de ses chiffres.
 *
 * @author Hamza SRAIDI
 */
class AdminStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_the_statistics(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
    }

    public function test_the_admin_link_is_shown_to_admins_only(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee(route('admin.dashboard'));
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertSee(route('admin.dashboard'));
    }

    public function test_admins_land_on_a_welcome_page_with_quick_access(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Hamza']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Bonjour, Hamza')
            ->assertSee('Accès rapide')
            ->assertSee(route('admin.reports'))
            ->assertSee(route('admin.settings.edit'))
            ->assertDontSee('Nouveau tableau');

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee('Accès rapide');
    }

    public function test_is_admin_cannot_be_mass_assigned_from_the_profile_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'X', 'email' => $user->email, 'is_admin' => true]);

        $this->assertFalse($user->refresh()->is_admin);
    }

    public function test_overview_only_counts_submitted_content(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        User::factory()->create(); // a user without sheets

        $aliceDraft = Spreadsheet::factory()->for($alice)->create(['year' => 2025, 'cells' => [['ignored draft']]]);
        $aliceSheet = Spreadsheet::factory()->for($alice)->create(['year' => 2026]);
        $bobSheet = Spreadsheet::factory()->for($bob)->create(['year' => 2026]);
        $bobOld = Spreadsheet::factory()->for($bob)->create(['year' => 2020]);

        // Deux versions du tableau d'Alice : seule la dernière compte.
        SpreadsheetSubmission::factory()->for($aliceSheet)->for($alice)->create(['cells' => [['old', 'old', 'old']], 'submitted_at' => now()->subDay()]);
        SpreadsheetSubmission::factory()->for($aliceSheet)->for($alice)->create(['cells' => [['a', null, 3], [null, null, null], ['', 'b', null]]]);
        SpreadsheetSubmission::factory()->for($bobSheet)->for($bob)->create(['cells' => [[1]], 'submitted_at' => now()->subHour()]);
        SpreadsheetSubmission::factory()->for($bobOld)->for($bob)->create(['cells' => [['x']], 'submitted_at' => now()->subYear()]);

        $stats = app(SpreadsheetStatisticsService::class)->overview();

        $this->assertSame(3, $stats['users']);
        $this->assertSame(4, $stats['spreadsheets']);
        $this->assertSame(3, $stats['submitted']);
        $this->assertSame(1, $stats['awaiting']); // the never-submitted draft
        $this->assertSame(2, $stats['active_users']);
        $this->assertSame(5, $stats['filled_cells']); // a, 3, b, 1, x
        $this->assertSame(4, $stats['used_rows']);
        $this->assertSame([2026 => 2, 2020 => 1], $stats['per_year']->pluck('total', 'year')->all());
        $this->assertSame([$bob->id, $alice->id], $stats['top_users']->pluck('id')->all());
        $this->assertTrue($stats['recent']->first()->is($aliceSheet->latestSubmission));
    }

    public function test_admin_page_shows_the_metrics(): void
    {
        Spreadsheet::factory()->count(3)->create();

        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertOk()
            ->assertSee('Statistiques de tous les tableaux')
            ->assertSee('Tableaux soumis par année');
    }
}
