<?php

namespace Database\Factories;

use App\Enums\UserActivityAction;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Lignes du journal des utilisateurs pour les tests.
 *
 * @extends Factory<UserActivity>
 *
 * @author Hamza SRAIDI
 */
class UserActivityFactory extends Factory
{
    /**
     * Par défaut : une connexion réussie.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => UserActivityAction::Login,
            'description' => null,
            'ip' => fake()->ipv4(),
            'created_at' => now(),
        ];
    }
}
