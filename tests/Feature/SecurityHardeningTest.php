<?php

namespace Tests\Feature;

use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : Protections de sécurité : validation des comptes, réinitialisation discrète, limite d'essais par adresse IP, en-têtes HTTP et mots de passe robustes.
 *
 * @author Hamza SRAIDI
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_accounts_wait_for_an_administrator_approval(): void
    {
        $this->post('/register', [
            'name' => 'Salma',
            'email' => 'salma@example.com',
            'password' => 'Secret-Pass1',
            'password_confirmation' => 'Secret-Pass1',
            'organization_unit_id' => OrganizationUnit::factory()->create()->id,
        ]);
        $user = User::query()->where('email', 'salma@example.com')->sole();
        $this->assertNull($user->approved_at);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('approval.notice'));
        $this->actingAs($user)->get('/approval-pending')->assertOk()->assertSee('Compte en attente de validation');
        $this->actingAs($user)->getJson('/api/v1/spreadsheets')->assertForbidden();

        $this->actingAs(User::factory()->create())->patch("/admin/users/{$user->id}/approve")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/users')->assertSee('En attente de validation : 1');
        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/users/{$user->id}/approve")->assertSessionHas('status');

        $this->assertNotNull($user->fresh()->approved_at);
        $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
    }

    public function test_password_reset_does_not_reveal_whether_an_account_exists(): void
    {
        $user = User::factory()->create();

        $known = $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHasNoErrors();

        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
    }

    public function test_login_is_limited_per_ip_address_whatever_the_email(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->post('/login', ['email' => "spray{$i}@example.com", 'password' => 'wrong'])->assertRedirect();
        }

        $this->post('/login', ['email' => 'spray21@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_responses_carry_the_security_headers(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By')
            ->assertDontSeeText('Hamza SRAIDI');

        $this->assertStringContainsString("frame-ancestors 'none'", $this->get('/login')->headers->get('Content-Security-Policy'));
    }

    public function test_weak_passwords_are_refused(): void
    {
        $this->post('/register', [
            'name' => 'Salma',
            'email' => 'salma@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'organization_unit_id' => OrganizationUnit::factory()->create()->id,
        ])->assertSessionHasErrors('password');
    }
}
