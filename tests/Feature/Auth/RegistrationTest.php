<?php

namespace Tests\Feature\Auth;

use App\Models\OrganizationUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : Inscription d'un nouveau compte rattaché à une chambre ou une cour.
 *
 * @author Hamza SRAIDI
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Secret-Pass1',
            'password_confirmation' => 'Secret-Pass1',
            'organization_unit_id' => OrganizationUnit::factory()->create()->id,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
