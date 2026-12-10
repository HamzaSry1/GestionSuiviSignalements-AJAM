<?php

namespace Tests\Feature;

use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : Pages des tableaux : tableau de bord, ouverture par année, création, renommage et suppression.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_app_starts_on_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_signed_in_users_go_from_login_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/dashboard');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/spreadsheets/2026')->assertRedirect('/login');
    }

    public function test_dashboard_shows_only_the_users_sheets(): void
    {
        $user = User::factory()->create();
        Spreadsheet::factory()->for($user)->create(['year' => 2025, 'title' => 'Budget 2025']);
        Spreadsheet::factory()->create(['year' => 2019, 'title' => 'Not mine']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Budget 2025')
            ->assertDontSee('Not mine');
    }

    public function test_the_new_spreadsheet_form_suggests_the_first_free_year(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 1));
        $user = User::factory()->create();
        Spreadsheet::factory()->for($user)->create(['year' => 2026]);
        Spreadsheet::factory()->for($user)->create(['year' => 2027]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Nouveau tableau')
            ->assertSee('value="2028"', false);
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

        // L'année d'un autre utilisateur n'est pas visible : la recherche se limite à l'utilisateur connecté.
        $this->actingAs(User::factory()->create())->get('/spreadsheets/2026')->assertNotFound();
    }

    public function test_owner_can_rename_and_delete_a_sheet(): void
    {
        $sheet = Spreadsheet::factory()->create(['title' => 'Old']);
        $this->actingAs($sheet->user);

        $this->patch("/spreadsheets/{$sheet->id}", ['title' => 'New name'])->assertRedirect('/dashboard');
        $this->assertSame('New name', $sheet->refresh()->title);

        $this->delete("/spreadsheets/{$sheet->id}")->assertRedirect('/dashboard');
        $this->assertModelMissing($sheet);
    }

    /**
     * Un tableau déjà soumis ne peut plus être supprimé : ses soumissions restent pour l'administrateur,
     * et le bouton Supprimer n'est plus proposé.
     */
    public function test_owner_cannot_delete_a_submitted_sheet(): void
    {
        $sheet = Spreadsheet::factory()->create(['year' => 2025]);
        $submission = SpreadsheetSubmission::factory()->create(['spreadsheet_id' => $sheet->id, 'user_id' => $sheet->user_id]);
        $draft = Spreadsheet::factory()->for($sheet->user)->create(['year' => 2026]);
        $this->actingAs($sheet->user);

        $this->delete("/spreadsheets/{$sheet->id}")->assertForbidden();

        $this->assertModelExists($sheet);
        $this->assertModelExists($submission);

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee(__('Delete the :year spreadsheet?', ['year' => 2025]))
            ->assertSee(__('Delete the :year spreadsheet?', ['year' => 2026]));
    }

    public function test_users_cannot_rename_or_delete_someone_elses_sheet(): void
    {
        $sheet = Spreadsheet::factory()->create(['title' => 'Old']);
        $this->actingAs(User::factory()->create());

        $this->patch("/spreadsheets/{$sheet->id}", ['title' => 'Hacked'])->assertForbidden();
        $this->delete("/spreadsheets/{$sheet->id}")->assertForbidden();

        $this->assertSame('Old', $sheet->refresh()->title);
    }
}
