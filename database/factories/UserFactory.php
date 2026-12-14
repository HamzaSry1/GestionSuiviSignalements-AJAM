<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fabrique de comptes utilisateurs pour les tests et le jeu de données de développement.
 *
 * @author Hamza SRAIDI
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Le mot de passe (haché une seule fois) utilisé par la fabrique.
     */
    protected static ?string $password;

    /**
     * État par défaut du modèle.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Le compte est administrateur.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
        ]);
    }
}
