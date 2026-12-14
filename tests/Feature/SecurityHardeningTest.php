<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : Protections de sécurité : connexion simple sans inscription publique, limite d'essais par adresse IP, en-têtes HTTP et mots de passe robustes.
 *
 * @author Hamza SRAIDI
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_login_screen_is_offered(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('/register')->assertDontSee('/forgot-password');

        foreach (['/register', '/forgot-password', '/verify-email', '/confirm-password', '/approval-pending'] as $removed) {
            $this->get($removed)->assertNotFound();
        }
        $this->post('/register', ['email' => 'salma@example.com'])->assertNotFound();
    }

    public function test_a_new_user_can_work_straight_away(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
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
        $this->actingAs(User::factory()->create())
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'password');
    }
}
