<?php

namespace Tests\Feature;

use App\Enums\MonitoringEntryType;
use App\Models\MonitoringEntry;
use App\Models\MonitoringSetting;
use App\Models\User;
use App\Services\MonitoringRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Module de monitoring : accès réservé aux administrateurs, enregistrement des événements et contrôle du module.
 *
 * @author Hamza SRAIDI
 */
class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_open_the_monitoring_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/monitoring')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/monitoring')
            ->assertOk()
            ->assertSeeText(['Activité', 'Performance', 'Erreurs', 'Sécurité', 'Serveur']);
    }

    public function test_pages_served_are_recorded_with_their_duration_and_status(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $entry = MonitoringEntry::query()->ofType(MonitoringEntryType::Request)->sole();
        $this->assertSame('GET /dashboard', $entry->label);
        $this->assertSame(200, $entry->status);
        $this->assertSame($user->id, $entry->user_id);
        $this->assertNotNull($entry->duration_ms);
    }

    public function test_nothing_is_recorded_while_the_monitoring_is_switched_off(): void
    {
        MonitoringSetting::factory()->disabled()->create();

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);

        $this->assertDatabaseCount('monitoring_entries', 0);
    }

    public function test_failed_sign_ins_are_recorded_in_the_security_section(): void
    {
        $this->post('/login', ['email' => 'intruder@example.com', 'password' => 'wrong-password']);

        $this->assertDatabaseHas('monitoring_entries', ['type' => 'failed_login', 'label' => 'intruder@example.com']);
        $this->actingAs(User::factory()->admin()->create())->get('/admin/monitoring')->assertSeeText('intruder@example.com');
    }

    public function test_reported_errors_and_slow_queries_are_recorded(): void
    {
        MonitoringSetting::factory()->create(['slow_query_ms' => 0]);

        report(new RuntimeException('Boom'));
        User::query()->count();
        app(MonitoringRecorder::class)->terminate();

        $this->assertDatabaseHas('monitoring_entries', ['type' => 'exception', 'label' => RuntimeException::class]);
        $this->assertTrue(MonitoringEntry::query()->ofType(MonitoringEntryType::SlowQuery)->exists());
    }

    public function test_administrator_controls_the_module(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/monitoring/settings', [
            'enabled' => '1',
            'sections' => ['activity', 'server'],
            'refresh_seconds' => 60,
            'retention_days' => 7,
            'slow_request_ms' => 500,
            'slow_query_ms' => 50,
        ])->assertRedirect('/admin/monitoring');

        $settings = MonitoringSetting::query()->sole();
        $this->assertSame(['activity' => true, 'performance' => false, 'errors' => false, 'security' => false, 'server' => true], $settings->sections);
        $this->assertSame(60, $settings->refresh_seconds);

        // Une section masquée n'est ni affichée ni enregistrée : « performances » est coupée, les pages ne sont plus mesurées.
        MonitoringEntry::query()->delete();
        $this->actingAs($admin)->get('/admin/monitoring')->assertOk()->assertSeeText('Connectés maintenant')->assertDontSeeText('Pages les plus lentes');
        $this->assertFalse(MonitoringEntry::query()->ofType(MonitoringEntryType::Request)->exists());
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs(User::factory()->admin()->create())->put('/admin/monitoring/settings', [
            'sections' => ['unknown'],
            'refresh_seconds' => 7,
            'retention_days' => 0,
            'slow_request_ms' => 1,
            'slow_query_ms' => 1,
        ])->assertSessionHasErrors(['sections.0', 'refresh_seconds', 'retention_days', 'slow_request_ms', 'slow_query_ms']);
    }

    public function test_automatic_refresh_returns_only_the_panels_and_is_not_counted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/monitoring', ['X-Monitoring-Refresh' => '1'])
            ->assertOk()
            ->assertSee('data-refreshed-at', false)
            ->assertDontSee('<html', false);

        $this->assertDatabaseCount('monitoring_entries', 0);
    }

    public function test_administrator_clears_the_history(): void
    {
        MonitoringEntry::factory()->count(3)->create();
        MonitoringEntry::factory()->exception()->create();

        $this->actingAs(User::factory()->admin()->create())->delete('/admin/monitoring/entries')->assertRedirect('/admin/monitoring');

        // Il ne reste que la requête de suppression elle-même, enregistrée après l'envoi de la réponse.
        $this->assertSame(['DELETE /admin/monitoring/entries'], MonitoringEntry::query()->pluck('label')->all());
    }

    public function test_expired_entries_are_pruned(): void
    {
        MonitoringSetting::factory()->create(['retention_days' => 7]);
        MonitoringEntry::factory()->create(['created_at' => now()->subDays(8)]);
        MonitoringEntry::factory()->create(['created_at' => now()->subDays(2)]);

        $this->artisan('model:prune', ['--model' => [MonitoringEntry::class]])->assertSuccessful();

        $this->assertDatabaseCount('monitoring_entries', 1);
    }
}
