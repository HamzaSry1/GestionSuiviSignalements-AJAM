<?php

namespace Tests\Feature;

use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : API des tableaux : création, lecture, enregistrement, suppression et validation des données.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_use_the_api(): void
    {
        $this->getJson('/api/v1/spreadsheets')->assertUnauthorized();
        $this->postJson('/api/v1/spreadsheets', ['year' => 2026])->assertUnauthorized();
    }

    public function test_index_lists_only_the_users_own_sheets_newest_year_first_without_grid(): void
    {
        $user = User::factory()->create();
        Spreadsheet::factory()->for($user)->create(['year' => 2024]);
        Spreadsheet::factory()->for($user)->create(['year' => 2026]);
        Spreadsheet::factory()->create(['year' => 2025]); // someone else's

        $this->actingAs($user)->getJson('/api/v1/spreadsheets')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.year', 2026)
            ->assertJsonPath('data.1.year', 2024)
            ->assertJsonMissingPath('data.0.cells');
    }

    public function test_user_can_create_a_sheet_for_a_year(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/spreadsheets', ['year' => 2026]);

        $response->assertCreated()
            ->assertJsonPath('data.year', 2026)
            ->assertJsonPath('data.title', 'Tableau 2026')
            ->assertJsonCount(Spreadsheet::DEFAULT_ROWS, 'data.cells');

        $this->assertDatabaseHas('spreadsheets', ['user_id' => $user->id, 'year' => 2026]);
    }

    public function test_a_year_can_only_have_one_sheet_per_user(): void
    {
        $user = User::factory()->create();
        Spreadsheet::factory()->for($user)->create(['year' => 2026]);

        $this->actingAs($user)->postJson('/api/v1/spreadsheets', ['year' => 2026])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('year');

        // Un autre utilisateur peut toujours utiliser la même année.
        $this->actingAs(User::factory()->create())->postJson('/api/v1/spreadsheets', ['year' => 2026])
            ->assertCreated();
    }

    public function test_year_is_validated(): void
    {
        $user = User::factory()->create();

        foreach ([null, 'abc', 1899, 2101] as $year) {
            $this->actingAs($user)->postJson('/api/v1/spreadsheets', ['year' => $year])
                ->assertJsonValidationErrors('year');
        }
    }

    public function test_owner_can_read_and_save_the_grid(): void
    {
        $sheet = Spreadsheet::factory()->create();
        $grid = [['Month', 'Amount'], ['Jan', 1200.5], ['Feb', ''], [null, true]];

        $this->actingAs($sheet->user)->putJson("/api/v1/spreadsheets/{$sheet->id}", ['cells' => $grid])
            ->assertOk()
            ->assertJsonPath('data.cells', [['Month', 'Amount'], ['Jan', 1200.5], ['Feb', null], [null, true]]);

        $this->actingAs($sheet->user)->getJson("/api/v1/spreadsheets/{$sheet->id}")
            ->assertOk()
            ->assertJsonPath('data.cells.1.1', 1200.5);
    }

    public function test_grid_shape_and_cells_are_validated(): void
    {
        $sheet = Spreadsheet::factory()->create();
        $this->actingAs($sheet->user);

        $this->putJson("/api/v1/spreadsheets/{$sheet->id}", ['cells' => 'nope'])->assertJsonValidationErrors('cells');
        $this->putJson("/api/v1/spreadsheets/{$sheet->id}", ['cells' => ['row']])->assertJsonValidationErrors('cells');
        $this->putJson("/api/v1/spreadsheets/{$sheet->id}", ['cells' => [[['nested']]]])->assertJsonValidationErrors('cells');
        $this->putJson("/api/v1/spreadsheets/{$sheet->id}", [
            'cells' => [array_fill(0, Spreadsheet::MAX_COLS + 1, 1)],
        ])->assertJsonValidationErrors('cells');
    }

    public function test_owner_can_save_the_formatting(): void
    {
        $sheet = Spreadsheet::factory()->create();
        $formatting = [
            'merges' => [['row' => 0, 'col' => 0, 'rowspan' => 1, 'colspan' => 2]],
            'classes' => [
                ['row' => 0, 'col' => 0, 'className' => 'ht-table ht-table-head htCenter'],
                ['row' => 1, 'col' => 0, 'className' => ''],
                ['row' => 2, 'col' => 1, 'className' => 'ht-fill-yellow ht-color-red ht-num-currency ht-italic'],
            ],
            'frozen' => ['rows' => 1, 'cols' => 0],
        ];

        $this->actingAs($sheet->user)->putJson("/api/v1/spreadsheets/{$sheet->id}", ['formatting' => $formatting])
            ->assertOk()
            ->assertJsonPath('data.formatting.merges', $formatting['merges'])
            ->assertJsonPath('data.formatting.classes', [
                ['row' => 0, 'col' => 0, 'className' => 'ht-table ht-table-head htCenter'],
                ['row' => 2, 'col' => 1, 'className' => 'ht-fill-yellow ht-color-red ht-num-currency ht-italic'],
            ])
            ->assertJsonPath('data.formatting.frozen', ['rows' => 1, 'cols' => 0]);

        $this->assertNotNull($sheet->fresh()->edited_at);
    }

    public function test_formatting_is_validated(): void
    {
        $sheet = Spreadsheet::factory()->create();
        $this->actingAs($sheet->user);

        foreach ([
            'nope',
            ['classes' => [['row' => 0, 'col' => 0, 'className' => 'evil" onclick']]],
            ['classes' => [['row' => -1, 'col' => 0, 'className' => 'ht-bold']]],
            ['merges' => [['row' => 0, 'col' => 0, 'rowspan' => 0, 'colspan' => 2]]],
            ['classes' => [['row' => 0, 'col' => 0, 'className' => 'ht-fill-pink']]],
            ['frozen' => ['rows' => 500, 'cols' => 0]],
        ] as $formatting) {
            $this->putJson("/api/v1/spreadsheets/{$sheet->id}", ['formatting' => $formatting])
                ->assertJsonValidationErrors('formatting');
        }
    }

    public function test_users_cannot_touch_someone_elses_sheet(): void
    {
        $sheet = Spreadsheet::factory()->create();
        $intruder = User::factory()->create();
        $this->actingAs($intruder);

        $this->getJson("/api/v1/spreadsheets/{$sheet->id}")->assertForbidden();
        $this->putJson("/api/v1/spreadsheets/{$sheet->id}", ['cells' => [['x']]])->assertForbidden();
        $this->deleteJson("/api/v1/spreadsheets/{$sheet->id}")->assertForbidden();

        $this->assertDatabaseHas('spreadsheets', ['id' => $sheet->id]);
    }

    public function test_owner_can_delete_a_sheet(): void
    {
        $sheet = Spreadsheet::factory()->create();

        $this->actingAs($sheet->user)->deleteJson("/api/v1/spreadsheets/{$sheet->id}")->assertNoContent();

        $this->assertModelMissing($sheet);
    }

    /**
     * Par l'API non plus, un tableau déjà soumis ne peut pas être supprimé.
     */
    public function test_owner_cannot_delete_a_submitted_sheet_through_the_api(): void
    {
        $sheet = Spreadsheet::factory()->create();
        SpreadsheetSubmission::factory()->create(['spreadsheet_id' => $sheet->id, 'user_id' => $sheet->user_id]);

        $this->actingAs($sheet->user)->deleteJson("/api/v1/spreadsheets/{$sheet->id}")
            ->assertForbidden()
            ->assertJsonPath('message', __('A submitted spreadsheet cannot be deleted.'));

        $this->assertModelExists($sheet);
        $this->assertDatabaseCount('spreadsheet_submissions', 1);
    }
}
