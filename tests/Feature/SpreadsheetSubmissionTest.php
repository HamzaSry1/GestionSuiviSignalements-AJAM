<?php

namespace Tests\Feature;

use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use App\Notifications\SpreadsheetSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Tests : Soumission d'un tableau à l'administration : copie figée, notification et consultation par les administrateurs.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_submits_a_trimmed_snapshot_and_admins_are_notified(): void
    {
        Notification::fake();
        $admins = User::factory()->admin()->count(2)->create();
        $regular = User::factory()->create();
        $sheet = Spreadsheet::factory()->create([
            'cells' => [['Mois', 'Montant', null], ['Jan', 1200, null], [null, null, null]],
        ]);

        $this->actingAs($sheet->user)
            ->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")
            ->assertCreated()
            ->assertJsonPath('data.cells', [['Mois', 'Montant'], ['Jan', 1200]]);

        $submission = SpreadsheetSubmission::query()->sole();
        $this->assertSame($sheet->user_id, $submission->user_id);
        $this->assertSame($sheet->year, $submission->year);

        Notification::assertSentTo($admins, SpreadsheetSubmittedNotification::class,
            fn (SpreadsheetSubmittedNotification $notification) => $notification->submission->is($submission));
        Notification::assertNotSentTo($regular, SpreadsheetSubmittedNotification::class);
    }

    public function test_the_snapshot_keeps_the_formatting_and_the_formatted_area(): void
    {
        $formatting = [
            'merges' => [],
            'classes' => [['row' => 2, 'col' => 2, 'className' => 'ht-table']],
        ];
        $sheet = Spreadsheet::factory()->create([
            'cells' => [['Mois', null, null, null], [null, null, null, null], [null, null, null, null], [null, null, null, null]],
            'formatting' => $formatting,
        ]);

        $this->actingAs($sheet->user)
            ->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")
            ->assertCreated()
            ->assertJsonPath('data.formatting', $formatting)
            ->assertJsonCount(3, 'data.cells')
            ->assertJsonCount(3, 'data.cells.0');
    }

    public function test_empty_sheets_cannot_be_submitted(): void
    {
        $sheet = Spreadsheet::factory()->create(['cells' => Spreadsheet::emptyGrid(3, 3)]);

        $this->actingAs($sheet->user)
            ->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cells');

        $this->assertDatabaseCount('spreadsheet_submissions', 0);
    }

    public function test_only_the_owner_can_submit(): void
    {
        $sheet = Spreadsheet::factory()->create(['cells' => [['x']]]);

        $this->actingAs(User::factory()->admin()->create())
            ->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")
            ->assertForbidden();
    }

    public function test_admin_sees_the_submitted_version_not_the_draft(): void
    {
        $admin = User::factory()->admin()->create();
        $sheet = Spreadsheet::factory()->create(['cells' => [['submitted']]]);
        $this->actingAs($sheet->user)->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")->assertCreated();

        // L'utilisateur continue de modifier son brouillon après la soumission.
        $this->putJson("/api/v1/spreadsheets/{$sheet->id}", ['cells' => [['draft in progress']]])->assertOk();

        // Les administrateurs ne peuvent pas ouvrir le brouillon en cours...
        $this->actingAs($admin)->getJson("/api/v1/spreadsheets/{$sheet->id}")->assertForbidden();

        // ...seulement la copie soumise.
        $submission = SpreadsheetSubmission::query()->sole();
        $this->getJson("/api/v1/submissions/{$submission->id}")
            ->assertOk()
            ->assertJsonPath('data.cells', [['submitted']]);
    }

    public function test_other_users_cannot_read_a_submission(): void
    {
        $submission = SpreadsheetSubmission::factory()->create();

        $this->actingAs(User::factory()->create())->getJson("/api/v1/submissions/{$submission->id}")->assertForbidden();
        $this->actingAs($submission->user)->getJson("/api/v1/submissions/{$submission->id}")->assertOk();
    }

    public function test_dashboard_status_follows_edits_after_submission(): void
    {
        $sheet = Spreadsheet::factory()->create(['cells' => [['v1']]]);
        $this->actingAs($sheet->user);

        $this->get('/dashboard')->assertSee('Brouillon, non soumis');

        $this->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")->assertCreated();
        $this->get('/dashboard')->assertSee('Soumis')->assertDontSee('Brouillon, non soumis');

        $this->travel(1)->minute();
        $this->putJson("/api/v1/spreadsheets/{$sheet->id}", ['cells' => [['v2']]])->assertOk();
        $this->get('/dashboard')->assertSee('Modifié depuis la soumission');
    }

    public function test_renaming_does_not_count_as_an_unsubmitted_change(): void
    {
        $sheet = Spreadsheet::factory()->create(['cells' => [['v1']]]);
        $this->actingAs($sheet->user)->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions");

        $this->travel(1)->minute();
        $this->patch("/spreadsheets/{$sheet->id}", ['title' => 'Renamed']);

        $this->assertFalse($sheet->refresh()->hasUnsubmittedChanges());
    }

    public function test_admin_gets_a_badge_and_opening_the_submission_marks_it_read(): void
    {
        $admin = User::factory()->admin()->create();
        $sheet = Spreadsheet::factory()->create(['title' => 'Budget', 'cells' => [['x']]]);
        $this->actingAs($sheet->user)->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")->assertCreated();
        $submission = SpreadsheetSubmission::query()->sole();

        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->actingAs($admin)->get('/admin/submissions')
            ->assertOk()
            ->assertSee('Budget')
            ->assertSee('Nouveau');

        $this->get("/admin/submissions/{$submission->id}")
            ->assertOk()
            ->assertSee('data-readonly="true"', false);

        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_non_admins_cannot_open_the_submission_pages(): void
    {
        $submission = SpreadsheetSubmission::factory()->create();
        $this->actingAs($submission->user);

        $this->get('/admin/submissions')->assertForbidden();
        $this->get("/admin/submissions/{$submission->id}")->assertForbidden();
    }
}
