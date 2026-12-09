<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests : Langue de l'interface : français par défaut, arabe de droite à gauche, langue appliquée au tableur et aux messages, langues inconnues refusées.
 *
 * @author Hamza SRAIDI
 */
class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_french_is_the_default_language(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="fr" dir="ltr">', false)
            ->assertSee('Se connecter');
    }

    public function test_switching_to_arabic_renders_right_to_left(): void
    {
        $this->from('/login')->get('/locale/ar')->assertRedirect('/login');

        $this->get('/login')
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('تسجيل الدخول');
    }

    public function test_the_chosen_language_applies_to_the_grid_and_validation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['locale' => 'ar'])->get('/dashboard')
            ->assertSee('جداولي');

        $this->actingAs($user)->withSession(['locale' => 'ar'])
            ->postJson('/api/v1/spreadsheets', [])
            ->assertJsonPath('errors.year.0', 'حقل السنة مطلوب.');
    }

    public function test_unknown_languages_are_rejected(): void
    {
        $this->get('/locale/de')->assertNotFound();
    }
}
