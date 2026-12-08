<?php

namespace Tests\Feature;

use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpreadsheetPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/spreadsheets')->assertRedirect('/login');
        $this->get('/spreadsheets/2026')->assertRedirect('/login');
    }

    public function test_index_shows_the_users_years(): void
    {
        $user = User::factory()->create();
        Spreadsheet::factory()->for($user)->create(['year' => 2025, 'title' => 'Budget 2025']);
        Spreadsheet::factory()->create(['year' => 2019, 'title' => 'Not mine']);

        $this->actingAs($user)->get('/spreadsheets')
            ->assertOk()
            ->assertSee('Budget 2025')
            ->assertDontSee('Not mine');
    }

    public function test_creating_a_year_redirects_to_its_sheet(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/spreadsheets', ['year' => 2027, 'title' => 'Plan'])
            ->assertRedirect('/spreadsheets/2027');

        $this->actingAs($user)->get('/spreadsheets/2027')
            ->assertOk()
            ->assertSee('Plan')
            ->assertSee('id="spreadsheet"', false);
    }

    public function test_a_year_without_a_sheet_returns_404(): void
    {
        $owner = User::factory()->create();
        Spreadsheet::factory()->for($owner)->create(['year' => 2026]);

        // Another user's year is not visible: lookups are scoped to the current user.
        $this->actingAs(User::factory()->create())->get('/spreadsheets/2026')->assertNotFound();
    }
}
