<?php

namespace Tests\Feature;

use App\Enums\UserActivityAction;
use App\Models\Spreadsheet;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Journal des utilisateurs : ce qui y est noté, et la page de l'administration qui l'affiche.
 *
 * @author Hamza SRAIDI
 */
class UserActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_failed_sign_in_and_sign_out_are_recorded(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/logout');

        $this->assertSame(
            [UserActivityAction::FailedLogin, UserActivityAction::Login, UserActivityAction::Logout],
            UserActivity::query()->orderBy('id')->get()->pluck('action')->all(),
        );
        $this->assertSame($user->email, UserActivity::query()->where('action', UserActivityAction::FailedLogin)->value('description'));
    }

    public function test_creating_and_submitting_a_spreadsheet_are_recorded(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('spreadsheets.store'), ['year' => 2026]);
        $spreadsheet = Spreadsheet::query()->firstOrFail();
        $spreadsheet->update(['cells' => [['x']]]);
        $this->actingAs($user)->postJson("/api/v1/spreadsheets/{$spreadsheet->id}/submissions")->assertCreated();

        $this->assertDatabaseHas('user_activities', ['user_id' => $user->id, 'action' => UserActivityAction::SpreadsheetCreated->value]);
        $this->assertDatabaseHas('user_activities', ['user_id' => $user->id, 'action' => UserActivityAction::SpreadsheetSubmitted->value]);
    }

    public function test_admin_sees_the_log_and_can_filter_it_by_user(): void
    {
        $admin = User::factory()->admin()->create();
        $alice = User::factory()->create(['name' => 'Alice Alaoui']);
        $bob = User::factory()->create(['name' => 'Bob Bennani']);
        UserActivity::factory()->for($alice)->create(['action' => UserActivityAction::SpreadsheetSubmitted, 'description' => 'Tableau Alice']);
        UserActivity::factory()->for($bob)->create(['description' => 'Tableau Bob']);

        $this->actingAs($admin)->get(route('admin.activity'))
            ->assertOk()
            ->assertSee('Tableau Alice')
            ->assertSee('Tableau Bob');

        $this->actingAs($admin)->get(route('admin.activity', ['user' => $alice->id]))
            ->assertOk()
            ->assertSee('Tableau Alice')
            ->assertDontSee('Tableau Bob');
    }

    public function test_regular_user_cannot_open_the_log(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.activity'))->assertForbidden();
    }

    public function test_the_monitoring_pages_no_longer_exist(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/monitoring')->assertNotFound();
    }
}
