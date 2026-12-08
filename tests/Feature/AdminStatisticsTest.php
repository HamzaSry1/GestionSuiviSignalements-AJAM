<?php

namespace Tests\Feature;

use App\Models\Spreadsheet;
use App\Models\User;
use App\Services\SpreadsheetStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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

    public function test_is_admin_cannot_be_mass_assigned_from_the_profile_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'X', 'email' => $user->email, 'is_admin' => true]);

        $this->assertFalse($user->refresh()->is_admin);
    }

    public function test_overview_counts_sheets_users_and_content(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        User::factory()->create(); // a user without sheets

        Spreadsheet::factory()->for($alice)->create(['year' => 2025, 'cells' => [['a', null, 3], [null, null, null], ['', 'b', null]]]);
        Spreadsheet::factory()->for($alice)->create(['year' => 2026, 'cells' => [[1]]]);
        Spreadsheet::factory()->for($bob)->create(['year' => 2026, 'cells' => [[null]]]);
        Spreadsheet::factory()->for($bob)->create(['year' => 2020, 'cells' => [['x']], 'updated_at' => now()->subYear()]);

        $stats = app(SpreadsheetStatisticsService::class)->overview();

        $this->assertSame(3, $stats['users']);
        $this->assertSame(4, $stats['spreadsheets']);
        $this->assertSame(2, $stats['active_users']);
        $this->assertSame(1.3, $stats['avg_per_user']);
        $this->assertSame(5, $stats['filled_cells']); // a, 3, b, 1, x
        $this->assertSame(4, $stats['used_rows']);
        $this->assertSame([2026 => 2, 2025 => 1, 2020 => 1], $stats['per_year']->pluck('total', 'year')->all());
        $this->assertSame($alice->id, $stats['top_users']->first()->id);
    }

    public function test_admin_page_shows_the_metrics(): void
    {
        Spreadsheet::factory()->count(3)->create();

        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertOk()
            ->assertSee('Statistiques de tous les tableaux')
            ->assertSee('Tableaux par année');
    }
}
