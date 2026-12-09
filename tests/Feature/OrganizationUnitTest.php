<?php

namespace Tests\Feature;

use App\Enums\OrganizationUnitType;
use App\Models\OrganizationUnit;
use App\Models\Spreadsheet;
use App\Models\User;
use Database\Seeders\OrganizationUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : Unités (cours régionales et chambres) : liste initiale, noms traduits, rattachement des comptes et statistiques par unité.
 *
 * @author Hamza SRAIDI
 */
class OrganizationUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_twelve_regional_courts_and_five_chambers_once(): void
    {
        $this->seed(OrganizationUnitSeeder::class);
        $this->seed(OrganizationUnitSeeder::class);

        $this->assertSame(12, OrganizationUnit::query()->where('type', OrganizationUnitType::RegionalCourt)->count());
        $this->assertSame(5, OrganizationUnit::query()->where('type', OrganizationUnitType::Chamber)->count());
    }

    public function test_unit_names_follow_the_language(): void
    {
        $this->seed(OrganizationUnitSeeder::class);
        $chamber = OrganizationUnit::query()->where('code', 'chambre-2')->sole();

        $this->assertSame('Chambre 2', $chamber->name);
        app()->setLocale('ar');
        $this->assertSame('الغرفة 2', $chamber->name);
    }

    public function test_registration_requires_a_valid_unit(): void
    {
        $unit = OrganizationUnit::factory()->create();
        $form = ['name' => 'Salma', 'email' => 'salma@example.com', 'password' => 'Secret-Pass1', 'password_confirmation' => 'Secret-Pass1'];

        $this->post('/register', $form)->assertSessionHasErrors('organization_unit_id');
        $this->post('/register', [...$form, 'organization_unit_id' => 999])->assertSessionHasErrors('organization_unit_id');
        $this->assertGuest();

        $this->post('/register', [...$form, 'organization_unit_id' => $unit->id])->assertRedirect('/dashboard');
        $this->assertSame($unit->id, User::query()->where('email', 'salma@example.com')->sole()->organization_unit_id);
    }

    public function test_admin_assigns_a_user_to_a_unit(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $chamber = OrganizationUnit::factory()->chamber()->create(['name_fr' => 'Chambre 3']);

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($user->email)->assertSee('Chambre 3');

        $this->actingAs($admin)->patch("/admin/users/{$user->id}", ['organization_unit_id' => $chamber->id])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertSame($chamber->id, $user->fresh()->organization_unit_id);

        $this->actingAs($admin)->patch("/admin/users/{$user->id}", ['organization_unit_id' => 999])
            ->assertSessionHasErrors('organization_unit_id');
    }

    public function test_regular_users_cannot_manage_users(): void
    {
        $user = User::factory()->create();
        $unit = OrganizationUnit::factory()->create();

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->patch("/admin/users/{$user->id}", ['organization_unit_id' => $unit->id])->assertForbidden();
        $this->assertNull($user->fresh()->organization_unit_id);
    }

    public function test_a_submission_keeps_the_unit_it_was_sent_from(): void
    {
        $unit = OrganizationUnit::factory()->create();
        $otherUnit = OrganizationUnit::factory()->create();
        $user = User::factory()->create(['organization_unit_id' => $unit->id]);
        $sheet = Spreadsheet::factory()->for($user)->create(['cells' => [['x']]]);

        $this->actingAs($user)->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")->assertCreated();
        $user->update(['organization_unit_id' => $otherUnit->id]);

        $this->assertSame($unit->id, $sheet->submissions()->sole()->organization_unit_id);
    }

    public function test_admin_statistics_and_submissions_are_broken_down_by_unit(): void
    {
        $admin = User::factory()->admin()->create();
        $fes = OrganizationUnit::factory()->create(['name_fr' => 'Fès-Meknès']);
        $chamber = OrganizationUnit::factory()->chamber()->create(['name_fr' => 'Chambre 1']);
        $fesUser = User::factory()->create(['organization_unit_id' => $fes->id]);
        $chamberUser = User::factory()->create(['organization_unit_id' => $chamber->id]);

        foreach ([[$fesUser, 'Rapport Fès'], [$chamberUser, 'Rapport chambre']] as [$user, $title]) {
            $sheet = Spreadsheet::factory()->for($user)->create(['title' => $title, 'cells' => [['x']]]);
            $this->actingAs($user)->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")->assertCreated();
            $this->actingAs($user)->postJson("/api/v1/spreadsheets/{$sheet->id}/submissions")->assertCreated();
        }

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Par cour régionale et chambre')
            ->assertSee('Fès-Meknès')
            ->assertViewHas('stats', fn (array $stats): bool => $stats['per_unit']->firstWhere('id', $fes->id)->submitted_count === 1
                && $stats['per_unit']->firstWhere('id', $fes->id)->users_count === 1);

        $this->actingAs($admin)->get("/admin/submissions?unit={$chamber->id}")
            ->assertOk()
            ->assertSee('Rapport chambre')
            ->assertDontSee('Rapport Fès');
    }
}
